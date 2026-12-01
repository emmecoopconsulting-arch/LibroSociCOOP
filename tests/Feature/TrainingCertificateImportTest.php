<?php

namespace Tests\Feature;

use App\Models\Socio;
use App\Models\TrainingCourse;
use App\Models\User;
use App\Services\TrainingCertificateImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use setasign\Fpdi\Fpdi;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TrainingCertificateImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_combined_pdf_is_split_and_the_course_rejects_duplicate_recipients(): void
    {
        Storage::fake('local');
        $course = TrainingCourse::create(['title' => 'Formazione', 'held_on' => '2026-11-25']);
        $mario = $this->person('Mario', 'RSSMRA80A01F205X');
        $anna = $this->person('Anna', 'BNCNNA85B41F205Y');
        $import = app(TrainingCertificateImport::class);
        $batch = $import->prepare($course, 5, [$this->upload('attestati.pdf', 4)], 'combined');
        $manifest = $import->manifest($course, 5, $batch);
        $assign = [$mario->id, $anna->id, $mario->id, 0];
        $this->assertSame(2, $import->confirm($course, $manifest, $assign));
        foreach ([$mario->id => 2, $anna->id => 1] as $id => $count) {
            $document = $course->documents()->where('socio_id', $id)->sole();
            $this->assertSame('attestato_corso', $document->tipo);
            $this->assertSame($count, (new Fpdi())->setSourceFile(Storage::disk('local')->path($document->file_path)));
        }
        $this->expectException(ValidationException::class);
        $import->confirm($course, $manifest, $assign);
    }

    public function test_operator_can_review_and_archive_an_original_pdf(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('operatore'));
        $this->actingAs($user);
        $this->get(route('formazione.index'))->assertOk();
        $this->post(route('formazione.create'), ['title' => 'Sicurezza', 'held_on' => '2026-11-26'])->assertRedirect();
        $course = TrainingCourse::sole();
        $person = $this->person('Mario', 'RSSMRA80A01F205X');
        $file = $this->upload('RSSMRA80A01F205X.pdf', 2);
        $original = file_get_contents($file->getRealPath());
        $review = $this->post(route('formazione.prepare', $course), ['mode' => 'individual', 'files' => [$file]]);
        $url = $review->assertRedirect()->headers->get('Location');
        $this->get($url)->assertOk()->assertSee('Codice fiscale');
        $this->post($url, ['assign' => [$person->id]])->assertRedirect(route('formazione.show', $course));
        $this->get(route('formazione.show', $course))->assertOk()->assertSee('Scarica attestato');
        $this->assertSame($original, Storage::disk('local')->get($person->documents()->sole()->file_path));
        $this->get($url)->assertStatus(410);
    }

    private function person(string $name, string $code): Socio
    {
        return Socio::create([
            'tipologia' => 'ordinario', 'nome' => $name, 'cognome' => 'Rossi', 'codice_fiscale' => $code,
            'data_ammissione' => '2026-01-01', 'stato' => 'attivo', 'quota_sociale' => 0, 'capitale_versato' => 0,
        ]);
    }

    private function upload(string $name, int $pages): UploadedFile
    {
        $pdf = new Fpdi();
        for ($i = 1; $i <= $pages; $i++) {
            $pdf->AddPage();
            $pdf->SetFont('Arial', '', 12);
            $pdf->Text(10, 10, "Pagina $i");
        }
        return UploadedFile::fake()->createWithContent($name, $pdf->Output('S'));
    }
}
