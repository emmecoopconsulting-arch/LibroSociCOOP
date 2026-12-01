<?php

namespace App\Services;

use App\Models\Socio;
use App\Models\SocioDocument;
use App\Models\TrainingCourse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use setasign\Fpdi\Fpdi;
use Symfony\Component\Process\Process;
use Throwable;

class TrainingCertificateImport
{
    public function prepare(TrainingCourse $course, int $user, array $files, string $mode): string
    {
        $disk = Storage::disk('local');
        $batch = (string) Str::uuid();
        $directory = "training-imports/$user/$course->id/$batch";
        $sources = $rows = [];
        $people = Socio::get(['id', 'codice_fiscale', 'codice_socio', 'nome', 'cognome']);
        $reader = app(LocalPayrollOcrService::class);
        try {
            foreach ($files as $file) {
                $path = $disk->putFileAs($directory, $file, count($sources).'.pdf');
                throw_unless($path, \RuntimeException::class, 'Salvataggio temporaneo fallito.');
                $filename = $file->getClientOriginalName();
                $absolute = $disk->path($path);
                $pages = 1;
                if ($mode === 'combined') {
                    try {
                        $pages = (new Fpdi())->setSourceFile($absolute);
                    } catch (Throwable $e) {
                        throw ValidationException::withMessages(['files' => "Impossibile separare $filename. Verificare che il PDF sia leggibile e privo di protezioni."]);
                    }
                }
                if (count($rows) + $pages > 400) {
                    throw ValidationException::withMessages(['files' => 'Importare al massimo 400 assegnazioni per lotto.']);
                }
                $source = count($sources);
                $sources[] = compact('filename', 'path');
                $text = $this->extractText($absolute);
                $pageTexts = explode("\f", $text);
                for ($page = 1; $page <= $pages; $page++) {
                    $sample = $mode === 'individual' ? "$filename $text" : ($pageTexts[$page - 1] ?? '');
                    $match = $reader->matchSocio($sample, $people);
                    $rows[] = [
                        'source' => $source, 'page' => $mode === 'combined' ? $page : null,
                        'suggested' => $match['socio_id'], 'reason' => $match['reason'],
                    ];
                }
            }
            $manifest = compact('directory', 'sources', 'rows');
            throw_unless($disk->put("$directory/manifest.json", json_encode($manifest, JSON_THROW_ON_ERROR)), \RuntimeException::class);
        } catch (Throwable $error) {
            $disk->deleteDirectory($directory);
            throw $error;
        }

        return $batch;
    }

    private function extractText(string $path): string
    {
        try {
            $process = new Process(['pdftotext', '-layout', '-enc', 'UTF-8', $path, '-']);
            $process->setTimeout(15)->run();
            return $process->isSuccessful() ? $process->getOutput() : '';
        } catch (\Symfony\Component\Process\Exception\ExceptionInterface) {
            return '';
        }
    }

    public function manifest(TrainingCourse $course, int $user, string $batch): array
    {
        $disk = Storage::disk('local');
        $path = "training-imports/$user/$course->id/$batch/manifest.json";
        abort_unless($disk->exists($path) && $disk->lastModified($path) > now()->subDay()->timestamp, 410, 'Importazione scaduta. Ricaricare i PDF.');
        return json_decode($disk->get($path), true, flags: JSON_THROW_ON_ERROR);
    }

    public function confirm(TrainingCourse $course, array $manifest, array $assign): int
    {
        $groups = [];
        foreach ($manifest['rows'] as $i => $row) {
            $person = (int) $assign[$i];
            if ($person === 0) {
                continue;
            }
            if (isset($groups[$person]) && $groups[$person][0]['source'] !== $row['source']) {
                throw ValidationException::withMessages(['assign' => 'Due file diversi sono assegnati alla stessa persona. Verificare le assegnazioni.']);
            }
            $groups[$person][] = $row;
        }
        if (! $groups || Socio::whereKey(array_keys($groups))->count() !== count($groups)) {
            throw ValidationException::withMessages(['assign' => 'Selezionare almeno un destinatario e verificare le anagrafiche.']);
        }

        $disk = Storage::disk('local');
        $written = [];
        try {
            $documents = DB::transaction(function () use ($course, $groups, $manifest, $disk, &$written) {
                TrainingCourse::whereKey($course->id)->lockForUpdate()->firstOrFail();
                if ($course->documents()->whereIn('socio_id', array_keys($groups))->exists()) {
                    throw ValidationException::withMessages(['assign' => 'Un destinatario ha già un attestato per questo corso. Escludere le relative righe e confermare nuovamente.']);
                }
                $documents = [];
                foreach ($groups as $person => $rows) {
                    $source = $manifest['sources'][$rows[0]['source']]['path'];
                    $path = 'documenti-soci/'.$person.'/attestati/'.Str::uuid().'.pdf';
                    $written[] = $path;
                    if ($rows[0]['page'] === null) {
                        $saved = $disk->copy($source, $path);
                    } else {
                        $disk->makeDirectory(dirname($path));
                        app(LocalPayrollOcrService::class)->extractPages(
                            $disk->path($source), array_column($rows, 'page'), $disk->path($path),
                        );
                        $saved = $disk->exists($path);
                    }
                    throw_unless($saved, \RuntimeException::class, 'Archiviazione PDF fallita.');
                    $document = new SocioDocument([
                        'socio_id' => $person, 'training_course_id' => $course->id, 'tipo' => 'attestato_corso',
                        'file_path' => $path, 'data_rilascio' => $course->held_on, 'data_scadenza' => $course->expires_on,
                        'note' => $course->title,
                    ]);
                    $document->saveQuietly();
                    $documents[] = $document;
                }
                return $documents;
            });
        } catch (Throwable $error) {
            $disk->delete($written);
            throw $error;
        }
        foreach ($documents as $document) {
            app(S3ArchiveService::class)->archiveSocioDocument($document);
        }

        return count($documents);
    }
}
