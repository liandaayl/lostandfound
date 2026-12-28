<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BarangTemuan;
use App\Models\Klaim;
use App\Models\Loker;
use App\Models\Pengguna;
use App\Models\PengumumanHilang;
use App\Models\SerahTerima;
use App\Services\IdGeneratorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TemuKampusFlowTest extends TestCase
{
    private array $createdBarangIds = [];

    private array $createdPengumumanIds = [];

    private array $createdLokerIds = [];

    private array $createdUserIds = [];

    private array $createdLocalFiles = [];

    private array $createdPublicFiles = [];

    protected function tearDown(): void
    {
        try {
            if (! empty($this->createdBarangIds)) {
                AuditLog::whereIn('id_barang', $this->createdBarangIds)->delete();
                SerahTerima::whereIn('id_barang', $this->createdBarangIds)->delete();
                Klaim::whereIn('id_barang', $this->createdBarangIds)->delete();
                BarangTemuan::whereIn('id_barang', $this->createdBarangIds)->delete();
            }

            if (! empty($this->createdPengumumanIds)) {
                PengumumanHilang::whereIn('id_pengumuman', $this->createdPengumumanIds)->delete();
            }

            if (! empty($this->createdLokerIds)) {
                Loker::whereIn('id_loker', $this->createdLokerIds)->delete();
            }

            if (! empty($this->createdUserIds)) {
                Pengguna::whereIn('id_pengguna', $this->createdUserIds)->delete();
            }

            foreach ($this->createdLocalFiles as $file) {
                Storage::disk('local')->delete($file);
            }

            foreach ($this->createdPublicFiles as $file) {
                Storage::disk('public')->delete($file);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_public_portal_and_privacy_isolation(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Universitas Amikom Yogyakarta')
            ->assertSee('Universitas Gadjah Mada');

        $this->get('/kampus/KMP001')
            ->assertStatus(200)
            ->assertSee('Tumbler Stainless Hitam')
            ->assertSee('Foto Disamarkan')
            ->assertDontSee('Inisial N.A. warna putih')
            ->assertDontSee('asli_tumbler03.jpg');

        $this->get('/kampus/KMP001?tab=hilang')
            ->assertStatus(200)
            ->assertSee('Flashdisk Sandisk 32GB');

        $this->get('/barang/BRG0000003')
            ->assertStatus(200)
            ->assertSee('Ada tulisan nama apa di bagian bawah botol?')
            ->assertSee('Posko Keamanan Basement Gedung 5')
            ->assertDontSee('Inisial N.A. warna putih')
            ->assertDontSee('asli_tumbler03.jpg');

        $this->get('/api/kampus/KMP001/lokasi')
            ->assertStatus(200)
            ->assertJsonFragment(['id_lokasi' => 'LKS00001']);
    }

    public function test_selective_auth_intended_redirect_and_domain_registration(): void
    {
        $this->get('/lapor-temuan')->assertRedirect('/login');

        $this->get('/barang/BRG0000003/klaim')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'yulianda@students.amikom.ac.id',
            'password' => 'temukampus123',
        ])->assertRedirect('/barang/BRG0000003/klaim');

        $this->post('/logout')->assertRedirect('/');

        // Reject unregistered domain
        $this->post('/register', [
            'nama_lengkap' => 'Tamu Gmail',
            'email' => 'tamu@gmail.com',
            'nim_nip' => '99.99.9999',
            'no_hp' => '08123450000',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        // Accept subdomain matching amikom.ac.id
        $uniqueNim = 'TEST.'.substr((string) time(), -6);
        $uniqueEmail = 'test.'.substr((string) time(), -6).'@students.amikom.ac.id';

        $response = $this->post('/register', [
            'nama_lengkap' => 'Mahasiswa Uji Domain',
            'email' => $uniqueEmail,
            'nim_nip' => $uniqueNim,
            'no_hp' => '081299988877',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/');
        $created = Pengguna::where('email', $uniqueEmail)->first();
        $this->assertNotNull($created);
        $this->createdUserIds[] = $created->id_pengguna;
        $this->assertSame('KMP001', $created->id_kampus);
        $this->assertSame('Mahasiswa', $created->role);
    }

    public function test_full_temuan_stage1_cross_campus_claim_and_stage2_flow(): void
    {
        $idGen = app(IdGeneratorService::class);
        $lokerId = $idGen->generate('loker');
        Loker::create([
            'id_loker' => $lokerId,
            'kode_loker' => 'T-'.substr((string) time(), -4),
            'status_loker' => 'Kosong',
            'id_posko' => 'PSK00001',
        ]);
        $this->createdLokerIds[] = $lokerId;

        $mhsAmikom = Pengguna::findOrFail('USR0000004');
        $mhsUgm = Pengguna::findOrFail('USR0000005');
        $adminAmikom = Pengguna::findOrFail('USR0000002');
        $adminUgm = Pengguna::findOrFail('USR0000003');

        // 1. Mahasiswa Amikom melapor barang temuan
        $this->actingAs($mhsAmikom)
            ->post('/lapor-temuan', [
                'id_kampus' => 'KMP001',
                'id_lokasi' => 'LKS00001',
                'nama_barang' => 'Kalkulator Casio Uji',
                'kategori_barang' => 'Elektronik',
                'deskripsi_publik' => 'Kalkulator hitam tertinggal di meja Lab',
                'foto' => UploadedFile::fake()->image('casio.jpg', 640, 480),
                'pertanyaan_rahasia' => 'Apa stiker kecil di belakang casing?',
                'jawaban_rahasia' => 'Stiker biru bulat',
            ])
            ->assertRedirect();

        $barang = BarangTemuan::where('nama_barang', 'Kalkulator Casio Uji')->latest('waktu_lapor')->firstOrFail();
        $this->createdBarangIds[] = $barang->id_barang;
        $this->createdLocalFiles[] = $barang->foto_asli_admin;
        $this->createdPublicFiles[] = $barang->foto_publik;

        $this->assertSame('Menunggu Titip', $barang->status_barang);
        $this->assertNull($barang->id_loker);
        $this->assertTrue(Storage::disk('local')->exists($barang->foto_asli_admin));
        $this->assertTrue(Storage::disk('public')->exists($barang->foto_publik));

        // Privacy checks on private photo endpoint
        $this->actingAs($mhsAmikom)->get("/admin/media/foto-asli/{$barang->id_barang}")->assertStatus(403);
        $this->actingAs($adminUgm)->get("/admin/media/foto-asli/{$barang->id_barang}")->assertStatus(403);
        $this->actingAs($adminAmikom)->get("/admin/media/foto-asli/{$barang->id_barang}")->assertStatus(200);

        // Cross-campus admin attempt on sp_terima_titipan_posko fails cleanly with SQLSTATE 45000
        $this->actingAs($adminUgm)
            ->post('/admin/serah-terima/tahap-1', [
                'id_barang' => $barang->id_barang,
                'id_loker' => $lokerId,
                'foto_bukti' => UploadedFile::fake()->image('st1_wrong.jpg', 300, 300),
                'catatan_berita_acara' => 'Percobaan lintas admin',
            ])
            ->assertSessionHas('error');

        // 2. Admin Amikom executes Serah Terima Tahap 1 (sp_terima_titipan_posko)
        $this->actingAs($adminAmikom)
            ->post('/admin/serah-terima/tahap-1', [
                'id_barang' => $barang->id_barang,
                'id_loker' => $lokerId,
                'foto_bukti' => UploadedFile::fake()->image('st1_ok.jpg', 400, 400),
                'catatan_berita_acara' => 'Diterima baik oleh Satpam Amikom',
            ])
            ->assertRedirect('/admin/serah-terima/tahap-1')
            ->assertSessionHas('success');

        $barang->refresh();
        $st1 = SerahTerima::where('id_barang', $barang->id_barang)->where('tahap_serah_terima', 'PENITIPAN_KE_POSKO')->firstOrFail();
        $this->createdLocalFiles[] = $st1->foto_bukti;

        $this->assertSame('Tersedia di Posko', $barang->status_barang);
        $this->assertSame($lokerId, $barang->id_loker);
        $this->assertSame('Terisi', Loker::findOrFail($lokerId)->status_loker);

        // 3. Mahasiswa UGM (Lintas Kampus) mengajukan klaim atas barang di Amikom
        $this->actingAs($mhsUgm)
            ->post("/barang/{$barang->id_barang}/klaim", [
                'nomor_identitas' => $mhsUgm->nim_nip,
                'jawaban_pengklaim' => 'Stiker biru bulat di belakang',
            ])
            ->assertRedirect('/aktivitas-saya?tab=klaim')
            ->assertSessionHas('success');

        $klaim = Klaim::where('id_barang', $barang->id_barang)->firstOrFail();
        $barang->refresh();
        $this->assertSame('Dalam Klaim', $barang->status_barang);

        $integrasi = DB::selectOne('SELECT fn_cek_lintas_kampus(?) AS st', [$klaim->kode_klaim]);
        $this->assertSame('Lintas Kampus', $integrasi->st);

        // 4. Admin Amikom menyetujui klaim via v_monitoring_klaim_admin view check + update
        $this->actingAs($adminAmikom)
            ->get('/admin/klaim')
            ->assertStatus(200)
            ->assertSee($klaim->kode_klaim)
            ->assertSee('Lintas Kampus');

        $this->actingAs($adminAmikom)
            ->patch("/admin/klaim/{$klaim->kode_klaim}/status", [
                'status_klaim' => 'Disetujui',
            ])
            ->assertRedirect('/admin/klaim')
            ->assertSessionHas('success');

        // 5. Admin Amikom melaksanakan Serah Terima Tahap 2
        $this->actingAs($adminAmikom)
            ->post('/admin/serah-terima/tahap-2', [
                'kode_klaim' => $klaim->kode_klaim,
                'id_barang' => $barang->id_barang,
                'foto_bukti' => UploadedFile::fake()->image('st2_ok.jpg', 400, 400),
                'catatan_berita_acara' => 'KTM UGM terverifikasi, barang diserahkan',
            ])
            ->assertRedirect('/admin/klaim')
            ->assertSessionHas('success');

        $st2 = SerahTerima::where('kode_klaim', $klaim->kode_klaim)->firstOrFail();
        $this->createdLocalFiles[] = $st2->foto_bukti;

        $barang->refresh();
        $this->assertSame('Selesai', $barang->status_barang);
        $this->assertSame('Kosong', Loker::findOrFail($lokerId)->status_loker);
    }

    public function test_manual_non_mahasiswa_claim_reject_and_opsi2_retention_protection(): void
    {
        $idGen = app(IdGeneratorService::class);
        $lokerId = $idGen->generate('loker');
        Loker::create([
            'id_loker' => $lokerId,
            'kode_loker' => 'R-'.substr((string) time(), -4),
            'status_loker' => 'Terisi',
            'id_posko' => 'PSK00001',
        ]);
        $this->createdLokerIds[] = $lokerId;

        $barangId = $idGen->generate('barang_temuan');
        $barang = BarangTemuan::create([
            'id_barang' => $barangId,
            'nama_barang' => 'Dompet Uji Retensi Opsi 2',
            'kategori_barang' => 'Dompet & Kartu',
            'deskripsi_publik' => 'Dompet kulit kecil warna gelap',
            'foto_publik' => 'img/blur_dompet02.jpg',
            'foto_asli_admin' => 'img/asli_dompet02.jpg',
            'pertanyaan_rahasia' => 'Isi kartu di slot depan?',
            'jawaban_rahasia' => 'Kartu E-Money warna hitam',
            'status_barang' => 'Tersedia di Posko',
            'waktu_lapor' => now()->subDays(45),
            'id_kampus' => 'KMP001',
            'id_lokasi' => 'LKS00001',
            'id_loker' => $lokerId,
            'id_penemu' => 'USR0000004',
        ]);
        $this->createdBarangIds[] = $barangId;

        $adminAmikom = Pengguna::findOrFail('USR0000002');

        // 1. Klaim manual non-mahasiswa (sp_input_klaim_non_mahasiswa) + tolak kembali
        $this->actingAs($adminAmikom)
            ->post('/admin/klaim/manual', [
                'id_barang' => $barangId,
                'nama_pengklaim_umum' => 'Budi Kurir',
                'no_hp_umum' => '0855123456',
                'jenis_identitas' => 'SIM',
                'nomor_identitas' => '123456789012',
                'jawaban_pengklaim' => 'Kartu Flazz biru',
            ])
            ->assertRedirect('/admin/klaim')
            ->assertSessionHas('success');

        $klaim = Klaim::where('id_barang', $barangId)->firstOrFail();
        $this->assertSame('UMUM', $klaim->tipe_pengklaim);
        $this->assertNull($klaim->id_pengguna);

        $this->actingAs($adminAmikom)
            ->patch("/admin/klaim/{$klaim->kode_klaim}/status", [
                'status_klaim' => 'Ditolak',
            ])
            ->assertRedirect('/admin/klaim');

        $barang->refresh();
        $this->assertSame('Tersedia di Posko', $barang->status_barang);

        // 2. Opsi 2: Percobaan paksa Dimusnahkan pada Dompet & Kartu harus ditolak Error 3819
        $this->actingAs($adminAmikom)
            ->patch('/admin/retensi', [
                'id_barang' => $barangId,
                'status_akhir' => 'Dimusnahkan',
            ])
            ->assertSessionHas('error', "Dokumen pribadi & dompet tidak dapat dihibahkan atau dimusnahkan. Pilih 'Diserahkan ke Instansi' atau 'Diarsipkan'.");

        $barang->refresh();
        $this->assertSame('Tersedia di Posko', $barang->status_barang);

        // 3. Opsi 2 valid: Diarsipkan -> trigger mengosongkan loker dan mencatat RETENSI_BARANG
        $this->actingAs($adminAmikom)
            ->patch('/admin/retensi', [
                'id_barang' => $barangId,
                'status_akhir' => 'Diarsipkan',
            ])
            ->assertRedirect('/admin/retensi')
            ->assertSessionHas('success');

        $barang->refresh();
        $this->assertSame('Diarsipkan', $barang->status_barang);
        $this->assertSame('Kosong', Loker::findOrFail($lokerId)->status_loker);
        $this->assertDatabaseHas('audit_log', [
            'id_barang' => $barangId,
            'jenis_aksi' => 'RETENSI_BARANG',
        ]);
    }

    public function test_pengumuman_hilang_and_superadmin_rbac(): void
    {
        $mhsAmikom = Pengguna::findOrFail('USR0000004');
        $adminAmikom = Pengguna::findOrFail('USR0000002');
        $superAdmin = Pengguna::findOrFail('USR0000001');

        // Mahasiswa posts lost item and marks it found
        $this->actingAs($mhsAmikom)
            ->post('/lapor-hilang', [
                'id_kampus' => 'KMP001',
                'id_lokasi' => 'LKS00001',
                'nama_barang' => 'Kunci Motor Uji',
                'kategori_barang' => 'Aksesoris Kendaraan',
                'deskripsi_detail' => 'Kunci motor Honda dengan gantungan biru',
                'perkiraan_waktu_hilang' => now()->subHour()->format('Y-m-d H:i:s'),
                'kontak_pelapor' => '08130000004',
                'foto' => UploadedFile::fake()->image('kunci.jpg', 500, 500),
            ])
            ->assertRedirect('/aktivitas-saya?tab=pengumuman')
            ->assertSessionHas('success');

        $pngMhs = PengumumanHilang::where('nama_barang', 'Kunci Motor Uji')->firstOrFail();
        $this->createdPengumumanIds[] = $pngMhs->id_pengumuman;
        $this->createdPublicFiles[] = $pngMhs->foto_jelas;

        $this->actingAs($mhsAmikom)
            ->patch("/lapor-hilang/{$pngMhs->id_pengumuman}/selesai")
            ->assertRedirect('/aktivitas-saya?tab=pengumuman');

        $this->assertSame('Sudah Ditemukan', $pngMhs->fresh()->status_pengumuman);

        // Admin helps umum post announcement
        $this->actingAs($adminAmikom)
            ->post('/admin/pengumuman-umum', [
                'id_lokasi' => 'LKS00001',
                'nama_barang' => 'Tas Ransel Tamu Uji',
                'kategori_barang' => 'Perlengkapan Pribadi',
                'deskripsi_detail' => 'Tas hitam tertinggal di pos satpam depan',
                'perkiraan_waktu_hilang' => now()->subHours(2)->format('Y-m-d H:i:s'),
                'nama_pelapor_umum' => 'Bapak Tamu Uji',
                'kontak_pelapor' => '081234567890',
                'foto' => UploadedFile::fake()->image('tas.jpg', 500, 500),
            ])
            ->assertRedirect('/admin/pengumuman-umum')
            ->assertSessionHas('success');

        $pngUmum = PengumumanHilang::where('nama_barang', 'Tas Ransel Tamu Uji')->firstOrFail();
        $this->createdPengumumanIds[] = $pngUmum->id_pengumuman;
        $this->createdPublicFiles[] = $pngUmum->foto_jelas;
        $this->assertNull($pngUmum->id_pengguna);

        // RBAC boundaries & SuperAdmin pages
        $this->actingAs($mhsAmikom)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($mhsAmikom)->get('/superadmin/dashboard')->assertStatus(403);
        $this->actingAs($adminAmikom)->get('/superadmin/dashboard')->assertStatus(403);

        $this->actingAs($superAdmin)->get('/superadmin/dashboard')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/superadmin/kampus')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/superadmin/admin-kampus')->assertStatus(200);
    }

    public function test_all_admin_master_pages_mahasiswa_tabs_and_superadmin_crud(): void
    {
        $mhsAmikom = Pengguna::findOrFail('USR0000004');
        $adminAmikom = Pengguna::findOrFail('USR0000002');
        $superAdmin = Pengguna::findOrFail('USR0000001');

        // Guest auth pages
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);

        // Mahasiswa pages & all 3 aktivitas tabs
        $this->actingAs($mhsAmikom)->get('/lapor-temuan')->assertStatus(200);
        $this->actingAs($mhsAmikom)->get('/lapor-hilang')->assertStatus(200);
        $this->actingAs($mhsAmikom)->get('/aktivitas-saya?tab=temuan')->assertStatus(200);
        $this->actingAs($mhsAmikom)->get('/aktivitas-saya?tab=klaim')->assertStatus(200);
        $this->actingAs($mhsAmikom)->get('/aktivitas-saya?tab=pengumuman')->assertStatus(200);

        // Admin Kampus all GET pages
        $this->actingAs($adminAmikom)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/master/gedung')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/master/posko')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/master/loker')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/serah-terima/tahap-1')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/klaim')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/klaim/manual')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/pengumuman-umum')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/retensi')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/audit-log')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/media/foto-asli/BRG0000001')->assertStatus(200);
        $this->actingAs($adminAmikom)->get('/admin/media/serah-terima/SRH000000001')->assertStatus(200);

        // Admin CRUD Gedung & Loker + clean delete
        $this->actingAs($adminAmikom)->post('/admin/master/gedung', [
            'nama_gedung' => 'Gedung Uji Sementara',
            'lantai_zona' => 'Lantai 9',
        ])->assertRedirect('/admin/master/gedung');

        $gedungId = DB::table('gedung_lokasi')->where('nama_gedung', 'Gedung Uji Sementara')->value('id_lokasi');
        $this->assertNotNull($gedungId);
        $this->actingAs($adminAmikom)->delete("/admin/master/gedung/{$gedungId}")->assertRedirect('/admin/master/gedung');
        $this->assertDatabaseMissing('gedung_lokasi', ['id_lokasi' => $gedungId]);

        // SuperAdmin CRUD Kampus & clean delete
        $this->actingAs($superAdmin)->post('/superadmin/kampus', [
            'nama_kampus' => 'Universitas Uji Sementara',
            'domain_email' => 'uji-sementara.ac.id',
            'alamat_kota' => 'Sleman',
            'batas_simpan_hari' => 30,
        ])->assertRedirect('/superadmin/kampus');

        $kampusId = DB::table('kampus')->where('domain_email', 'uji-sementara.ac.id')->value('id_kampus');
        $this->assertNotNull($kampusId);
        $this->actingAs($superAdmin)->delete("/superadmin/kampus/{$kampusId}")->assertRedirect('/superadmin/kampus');
        $this->assertDatabaseMissing('kampus', ['id_kampus' => $kampusId]);
    }
}
