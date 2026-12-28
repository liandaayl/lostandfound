<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

class ImagePrivacyService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = ImageManager::usingDriver(GdDriver::class);
    }

    /**
     * Store original photo privately for Admin Kampus and generate blurred copy for public catalog.
     *
     * @return array{foto_asli_admin: string, foto_publik: string}
     */
    public function storeTemuanPhotos(UploadedFile $file): array
    {
        $uuid = (string) Str::uuid();
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $origFilename = "{$uuid}.{$ext}";
        $blurFilename = "{$uuid}.jpg";

        // 1. Foto asli (privat, hanya dapat diakses Admin Kampus pemilik barang)
        Storage::disk('local')->putFileAs('temuan_asli', $file, $origFilename);

        // 2. Salinan blur server-side kuat + strip EXIF untuk katalog publik
        $blurred = $this->manager
            ->decodeBinary($file->get())
            ->orient()
            ->scaleDown(width: 900)
            ->blur(35)
            ->encode(new JpegEncoder(quality: 82, strip: true));

        Storage::disk('public')->put("temuan_publik/{$blurFilename}", (string) $blurred);

        return [
            'foto_asli_admin' => "temuan_asli/{$origFilename}",
            'foto_publik' => "temuan_publik/{$blurFilename}",
        ];
    }

    /**
     * Store clear photo for lost item announcement on public disk.
     */
    public function storePengumumanPhoto(UploadedFile $file): string
    {
        $uuid = (string) Str::uuid();
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = "{$uuid}.{$ext}";

        Storage::disk('public')->putFileAs('pengumuman_hilang', $file, $filename);

        return "pengumuman_hilang/{$filename}";
    }

    /**
     * Store private handover proof photo for Stage 1 and Stage 2.
     */
    public function storeSerahTerimaPhoto(UploadedFile $file): string
    {
        $uuid = (string) Str::uuid();
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = "{$uuid}.{$ext}";

        Storage::disk('local')->putFileAs('serah_terima', $file, $filename);

        return "serah_terima/{$filename}";
    }

    /**
     * Resolve public URL for either legacy seed paths (img/...) or storage paths.
     */
    public static function publicUrl(?string $path): string
    {
        if (! $path) {
            return asset('img/placeholder-item.svg');
        }

        $clean = ltrim($path, '/');

        if (str_starts_with($clean, 'img/')) {
            return asset($clean);
        }

        if (is_dir(public_path('storage/temuan_publik'))) {
            return asset('storage/'.$clean);
        }

        return url('/media-publik/'.$clean);
    }
}
