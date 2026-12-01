<?php

use App\Http\Controllers\Auth\InitialAdminSetupController;
use App\Models\Assemblea;
use App\Models\SocioMedicalVisit;
use App\Services\AssembleaService;
use App\Services\InitialAdminSetupService;
use App\Services\LibroSociExportService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (app(InitialAdminSetupService::class)->isRequired()) {
        return redirect()->route('setup.show');
    }

    return view('welcome');
});

Route::get('/setup', [InitialAdminSetupController::class, 'show'])->name('setup.show');
Route::post('/setup', [InitialAdminSetupController::class, 'store'])->name('setup.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/exports/libro-soci.pdf', fn (LibroSociExportService $service) => $service->pdfResponse())
        ->name('exports.libro-soci.pdf');

    Route::get('/exports/libro-soci.xlsx', fn (LibroSociExportService $service) => $service->excelResponse())
        ->name('exports.libro-soci.excel');

    Route::get('/assemblee/{assemblea}/download', fn (Assemblea $assemblea, AssembleaService $service) => $service->downloadResponse($assemblea))
        ->name('assemblee.download');

    Route::get('/local-files/file', function (Request $request) {
        try {
            $path = Crypt::decryptString((string) $request->query('path'));
        } catch (DecryptException) {
            abort(404);
        }

        $path = trim($path);
        $allowedPrefixes = [
            'assemblee/',
            'documenti-soci/',
            'svantaggio-soci/',
            'ordini-servizio/',
            'rapporti-interventi/',
            'verbali/',
            'verbali-cda/',
            'visite-mediche/',
        ];

        $isAllowedPath = $path !== ''
            && ! str_contains($path, '..')
            && collect($allowedPrefixes)->contains(fn (string $prefix): bool => str_starts_with($path, $prefix))
            && Storage::disk('local')->exists($path);

        abort_if(! $isAllowedPath, 404);

        $headers = [
            'Content-Type' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
        ];

        if ($request->boolean('download')) {
            return response()->download(
                Storage::disk('local')->path($path),
                basename($path),
                $headers
            );
        }

        return response()->file(
            Storage::disk('local')->path($path),
            $headers
        );
    })->name('local-files.file');

    Route::get('/visite-mediche/{visit}/download', function (SocioMedicalVisit $visit) {
        abort_if(blank($visit->pdf_path) || ! Storage::disk('local')->exists($visit->pdf_path), 404);

        return response()->download(
            Storage::disk('local')->path($visit->pdf_path),
            basename($visit->pdf_path),
            ['Content-Type' => 'application/pdf']
        );
    })->name('visite-mediche.download');

    Route::get('/visite-mediche/file', function (Request $request) {
        try {
            $path = Crypt::decryptString((string) $request->query('path'));
        } catch (DecryptException) {
            abort(404);
        }

        $path = trim($path);

        abort_if(
            $path === ''
            || str_contains($path, '..')
            || ! str_starts_with($path, 'visite-mediche/')
            || ! Storage::disk('local')->exists($path),
            404
        );

        if ($request->boolean('download')) {
            return response()->download(
                Storage::disk('local')->path($path),
                basename($path),
                ['Content-Type' => 'application/pdf']
            );
        }

        return response()->file(
            Storage::disk('local')->path($path),
            ['Content-Type' => 'application/pdf']
        );
    })->name('visite-mediche.file');
});

Route::middleware(['auth', 'can:manage-training'])->prefix('formazione')
    ->name('formazione.')->controller(\App\Http\Controllers\TrainingController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/corsi', 'create')->name('create');
        Route::get('/corsi/{course}', 'show')->name('show');
        Route::post('/corsi/{course}/import', 'prepare')->name('prepare');
        Route::get('/corsi/{course}/import/{batch}', 'review')->whereUuid('batch')->name('review');
        Route::get('/corsi/{course}/import/{batch}/{source}', 'preview')->whereUuid('batch')->whereNumber('source')->name('preview');
        Route::post('/corsi/{course}/import/{batch}', 'confirm')->whereUuid('batch')->name('confirm');
    });
