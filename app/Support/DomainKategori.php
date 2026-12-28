<?php

namespace App\Support;

final class DomainKategori
{
    public const KATEGORI_LIST = [
        'Dokumen & Identitas',
        'Dompet & Kartu',
        'Elektronik',
        'Aksesoris Kendaraan',
        'Perlengkapan Pribadi',
        'Lainnya',
    ];

    public const KATEGORI_SENSITIF = [
        'Dokumen & Identitas',
        'Dompet & Kartu',
    ];

    public const STATUS_RETENSI_SENSITIF = [
        'Diserahkan ke Instansi',
        'Diarsipkan',
    ];

    public const STATUS_RETENSI_UMUM = [
        'Dihibahkan',
        'Dimusnahkan',
        'Diserahkan ke Instansi',
        'Diarsipkan',
    ];

    public const STATUS_RETENSI_ALL = [
        'Dihibahkan',
        'Dimusnahkan',
        'Diserahkan ke Instansi',
        'Diarsipkan',
    ];

    public static function isSensitif(string $kategori): bool
    {
        return in_array($kategori, self::KATEGORI_SENSITIF, true);
    }

    public static function allowedRetensiStatuses(string $kategori): array
    {
        return self::isSensitif($kategori)
            ? self::STATUS_RETENSI_SENSITIF
            : self::STATUS_RETENSI_UMUM;
    }

    public static function statusBarangBadgeClass(string $status): string
    {
        return match ($status) {
            'Tersedia di Posko' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'Menunggu Titip', 'Dalam Klaim' => 'bg-amber-50 text-amber-700 border-amber-200',
            'Selesai' => 'bg-slate-100 text-slate-700 border-slate-200',
            'Diserahkan ke Instansi', 'Diarsipkan' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            'Dihibahkan' => 'bg-violet-50 text-violet-700 border-violet-200',
            'Dimusnahkan' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public static function statusKlaimBadgeClass(string $status): string
    {
        return match ($status) {
            'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'Menunggu Verifikasi' => 'bg-amber-50 text-amber-700 border-amber-200',
            'Ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public static function integrasiBadgeClass(string $status): string
    {
        return match ($status) {
            'Lintas Kampus' => 'bg-violet-50 text-violet-700 border-violet-200',
            'Non-Mahasiswa (Umum)' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            default => 'bg-blue-50 text-blue-700 border-blue-200',
        };
    }
}
