<?php

use App\Services\ImagePrivacyService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('temuan:reblur', function (ImagePrivacyService $imageService) {
    $count = $imageService->reblurExistingTemuanPhotos();
    $this->info("Berhasil memproses ulang blur kuat pada {$count} foto barang temuan.");
})->purpose('Terapkan ulang blur privasi kuat ke seluruh foto barang temuan yang sudah diunggah.');
