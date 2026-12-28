<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $idKampus = $request->user()->id_kampus;
        $aksi = trim((string) $request->query('aksi', ''));

        $query = AuditLog::with(['barangTemuan:id_barang,nama_barang,id_kampus', 'aktor:id_pengguna,nama_lengkap,role'])
            ->whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus));

        if ($aksi !== '') {
            $query->where('jenis_aksi', $aksi);
        }

        $logs = $query->orderByDesc('waktu_log')
            ->orderByDesc('id_log')
            ->paginate(20)
            ->withQueryString();

        $jenisAksiList = AuditLog::whereHas('barangTemuan', fn ($q) => $q->where('id_kampus', $idKampus))
            ->distinct()
            ->orderBy('jenis_aksi')
            ->pluck('jenis_aksi');

        return view('admin.audit-log', [
            'logs' => $logs,
            'aksi' => $aksi,
            'jenisAksiList' => $jenisAksiList,
        ]);
    }
}
