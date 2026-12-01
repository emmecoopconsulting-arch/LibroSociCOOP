<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::call(function (): void {
    $disk = \Illuminate\Support\Facades\Storage::disk('local');
    foreach ($disk->allFiles('training-imports') as $path) {
        if (basename($path) === 'manifest.json' && $disk->lastModified($path) < now()->subDay()->timestamp) {
            $disk->deleteDirectory(dirname($path));
        }
    }
})->name('training:purge-expired-imports')->hourly();
