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
     * Generate strong irreversible blur copy (strips EXIF and tiny details).
     */
    public function blurBinary(string $binary): string
    {
        $img = $this->manager->decodeBinary($binary)->orient();
        $maxDim = min(900, max(480, $img->width(), $img->height()));

        $blurred = $img
            ->scaleDown(width: 48, height: 48)
            ->blur(32)
            ->scale(width: $maxDim, height: $maxDim)
            ->blur(14)
            ->encode(new JpegEncoder(quality: 82, strip: true));

        return (string) $blurred;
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
        Storage::disk('public')->put(
            "temuan_publik/{$blurFilename}",
            $this->blurBinary($file->get())
        );

        return [
            'foto_asli_admin' => "temuan_asli/{$origFilename}",
            'foto_publik' => "temuan_publik/{$blurFilename}",
        ];
    }

    /**
     * Re-process existing uploaded temuan photos so older weak blurs become strongly obscured.
     */
    public function reblurExistingTemuanPhotos(): int
    {
        $updated = 0;

        foreach (\App\Models\BarangTemuan::query()->cursor() as $barang) {
            $asliPath = ltrim((string) $barang->foto_asli_admin, '/');
            $publikPath = ltrim((string) $barang->foto_publik, '/');

            if ($asliPath === '' || ! str_starts_with($asliPath, 'temuan_asli/')) {
                continue;
            }

            if (! Storage::disk('local')->exists($asliPath)) {
                continue;
            }

            $binary = Storage::disk('local')->get($asliPath);
            if ($publikPath === '' || ! str_starts_with($publikPath, 'temuan_publik/')) {
                $publikPath = 'temuan_publik/'.pathinfo($asliPath, PATHINFO_FILENAME).'.jpg';
                $barang->update(['foto_publik' => $publikPath]);
            }

            Storage::disk('public')->put($publikPath, $this->blurBinary($binary));
            $updated++;
        }

        return $updated;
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

        if (is_file(public_path('storage/'.$clean))) {
            return asset('storage/'.$clean);
        }

        return url('/media-publik/'.$clean);
    }
}
