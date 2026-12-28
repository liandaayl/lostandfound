<?php

namespace App\Services;

use Illuminate\Database\QueryException;

class DbExceptionTranslator
{
    public function toUserMessage(QueryException $e): string
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $rawMessage = (string) ($e->errorInfo[2] ?? $e->getMessage());

        // SQLSTATE 45000 (SIGNAL from MySQL Trigger / Stored Procedure)
        if ($sqlState === '45000' || $driverCode === 1644) {
            return trim($rawMessage) !== ''
                ? trim($rawMessage)
                : 'Operasi ditolak oleh aturan bisnis basis data.';
        }

        // MySQL Error 3819: Check constraint violated
        if ($driverCode === 3819) {
            if (str_contains($rawMessage, 'chk_bt_retensi_dokumen')) {
                return "Dokumen pribadi & dompet tidak dapat dihibahkan atau dimusnahkan. Pilih 'Diserahkan ke Instansi' atau 'Diarsipkan'.";
            }
            if (str_contains($rawMessage, 'chk_ph_waktu')) {
                return 'Perkiraan waktu hilang tidak boleh melebihi waktu posting saat ini.';
            }
            if (str_contains($rawMessage, 'chk_kampus_batas_simpan')) {
                return 'Batas masa simpan kampus harus antara 7 hingga 365 hari.';
            }
            if (str_contains($rawMessage, 'chk_pengguna_role_kampus')) {
                return 'Konfigurasi peran pengguna dan kampus tidak valid.';
            }
            if (str_contains($rawMessage, 'chk_bt_loker_wajib')) {
                return 'Barang temuan di posko wajib ditugaskan ke loker terlebih dahulu.';
            }
            if (str_contains($rawMessage, 'chk_klaim_tipe_pengklaim')) {
                return 'Data identitas atau kontak pengklaim tidak sesuai aturan tipe pengklaim.';
            }

            return 'Data yang dikirim melanggar aturan integritas basis data.';
        }

        // MySQL Error 1062: Duplicate unique key
        if ($driverCode === 1062) {
            if (str_contains($rawMessage, 'uq_pengguna_email')) {
                return 'Email tersebut sudah terdaftar di sistem.';
            }
            if (str_contains($rawMessage, 'uq_pengguna_nim_nip')) {
                return 'NIM atau NIP tersebut sudah digunakan oleh akun lain.';
            }
            if (str_contains($rawMessage, 'uq_kode_loker_posko')) {
                return 'Kode loker sudah digunakan pada posko ini.';
            }
            if (str_contains($rawMessage, 'uq_lokasi_per_kampus')) {
                return 'Kombinasi gedung dan lantai/zona sudah terdaftar pada kampus ini.';
            }
            if (str_contains($rawMessage, 'uq_posko_per_kampus')) {
                return 'Nama posko keamanan sudah terdaftar pada kampus ini.';
            }
            if (str_contains($rawMessage, 'uq_kampus_nama')) {
                return 'Nama kampus sudah terdaftar.';
            }
            if (str_contains($rawMessage, 'uq_kampus_domain')) {
                return 'Domain email kampus sudah terdaftar untuk kampus lain.';
            }
            if (str_contains($rawMessage, 'uq_st_barang_tahap')) {
                return 'Berita acara serah terima untuk tahap ini sudah tercatat pada barang tersebut.';
            }
            if (str_contains($rawMessage, 'uq_st_kode_klaim')) {
                return 'Klaim ini sudah memiliki berita acara pengambilan dari posko.';
            }

            return 'Data duplikat terdeteksi. Pastikan tidak ada kode atau nama yang sama.';
        }

        // MySQL Error 1451: Foreign key constraint prevents deletion
        if ($driverCode === 1451) {
            return 'Data tidak dapat dihapus karena masih digunakan oleh data transaksi atau master lain.';
        }

        return 'Terjadi kesalahan basis data saat memproses permintaan Anda. Silakan periksa kembali data yang diinputkan.';
    }
}
