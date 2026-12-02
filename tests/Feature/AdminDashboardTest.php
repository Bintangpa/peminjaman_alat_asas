<?php

namespace Tests\Feature;

use App\Models\Alat;
use App\Models\AlatUnit;
use App\Models\Kategori;
use App\Models\KodeAsetCounter;
use App\Models\LogAktivitas;
use App\Models\Opname;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.database', 'db_peminjaman_alat');
        DB::purge('mysql');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sistem Peminjaman Alat');
    }

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $petugas = User::where('role', 'petugas')->firstOrFail();

        $this->actingAs($petugas)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_login_and_view_all_admin_pages(): void
    {
        $maxLogId = (int) LogAktivitas::max('id_log');

        try {
            $response = $this->post('/login', [
                'username' => 'admin',
                'password' => 'admin123',
            ]);

            $response->assertRedirect('/admin/dashboard');
            $this->assertAuthenticated();

            $this->get('/admin/dashboard')
                ->assertOk()
                ->assertSee('Dashboard Administrator')
                ->assertSee('Komputer');

            $this->get('/admin/alat')
                ->assertOk()
                ->assertSee('Laptop Praktik');

            $this->get('/admin/alat/create')->assertOk();
            $this->get('/admin/alat/1/edit')->assertOk();

            $this->get('/admin/kategori')
                ->assertOk()
                ->assertSee('Elektronika');

            $this->get('/admin/kategori/create')->assertOk();
            $this->get('/admin/kategori/1/edit')->assertOk();

            $this->get('/admin/users')
                ->assertOk()
                ->assertSee('Administrator');

            $this->get('/admin/users/create')->assertOk();
            $this->get('/admin/users/1/edit')->assertOk();

            $this->get('/admin/peminjaman')
                ->assertOk()
                ->assertSee('Laporan');

            $this->get('/admin/logs')
                ->assertOk()
                ->assertSee('Riwayat Log Aktivitas');

            $this->get('/admin/unit')
                ->assertOk()
                ->assertSee('Manajemen Unit Fisik');

            $this->get('/admin/unit/create')->assertOk();
            $this->get('/admin/unit/print-labels')->assertOk();
            $this->get('/admin/opname')->assertOk();
        } finally {
            LogAktivitas::where('id_log', '>', $maxLogId)->delete();
        }
    }

    public function test_admin_crud_kategori_alat_and_user(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $maxLogId = (int) LogAktivitas::max('id_log');
        $suffix = (string) random_int(1000, 9999);

        try {
            $this->actingAs($admin);

            // Create, update, and delete Kategori
            $this->post('/admin/kategori', [
                'nama_kategori' => 'Kategori Uji ' . $suffix,
                'deskripsi' => 'Deskripsi uji',
                'warna_label' => '#2563eb',
            ])->assertRedirect('/admin/kategori');

            $kategori = Kategori::where('nama_kategori', 'Kategori Uji ' . $suffix)->firstOrFail();

            $this->put("/admin/kategori/{$kategori->id_kategori}", [
                'nama_kategori' => 'Kategori Edit ' . $suffix,
                'deskripsi' => 'Deskripsi edit',
                'warna_label' => '#16a34a',
            ])->assertRedirect('/admin/kategori');

            // Create Alat with blank barcode (auto-filled by trg_alat_bi_barcode), then update & delete
            $this->post('/admin/alat', [
                'id_kategori' => $kategori->id_kategori,
                'kode_alat' => 'TST-' . $suffix,
                'barcode' => '',
                'kode_prefix' => 'PC',
                'tingkat_pelabelan' => 'per_unit',
                'nama_alat' => 'Alat Uji ' . $suffix,
                'stok' => 5,
                'kondisi' => 'baik',
                'keterangan' => 'Uji otomatis',
            ])->assertRedirect('/admin/alat');

            $alat = Alat::where('kode_alat', 'TST-' . $suffix)->firstOrFail();
            $this->assertSame('TST-' . $suffix, $alat->barcode);

            $this->put("/admin/alat/{$alat->id_alat}", [
                'id_kategori' => $kategori->id_kategori,
                'kode_alat' => 'TST-' . $suffix,
                'barcode' => 'BC-' . $suffix,
                'kode_prefix' => 'PC',
                'tingkat_pelabelan' => 'per_unit',
                'nama_alat' => 'Alat Edit ' . $suffix,
                'stok' => 8,
                'kondisi' => 'rusak ringan',
                'keterangan' => 'Edit uji',
            ])->assertRedirect('/admin/alat');

            $this->delete("/admin/alat/{$alat->id_alat}")->assertRedirect('/admin/alat');
            $this->assertNull(Alat::find($alat->id_alat));

            $this->delete("/admin/kategori/{$kategori->id_kategori}")->assertRedirect('/admin/kategori');
            $this->assertNull(Kategori::find($kategori->id_kategori));

            // Create, toggle status, and delete User
            $this->post('/admin/users', [
                'nama_lengkap' => 'User Uji ' . $suffix,
                'username' => 'user_uji_' . $suffix,
                'password' => 'rahasia123',
                'role' => 'petugas',
                'no_telp' => '08123456789',
                'status' => 'aktif',
            ])->assertRedirect('/admin/users');

            $user = User::where('username', 'user_uji_' . $suffix)->firstOrFail();

            $this->patch("/admin/users/{$user->id_user}/toggle-status")->assertRedirect();
            $this->assertSame('nonaktif', $user->fresh()->status);

            $this->delete("/admin/users/{$user->id_user}")->assertRedirect('/admin/users');
            $this->assertNull(User::find($user->id_user));
        } finally {
            Alat::where('kode_alat', 'TST-' . $suffix)->delete();
            Kategori::whereIn('nama_kategori', ['Kategori Uji ' . $suffix, 'Kategori Edit ' . $suffix])->delete();
            User::where('username', 'user_uji_' . $suffix)->delete();
            LogAktivitas::where('id_log', '>', $maxLogId)->delete();
        }
    }

    public function test_unit_labeling_monotonic_sequence_qr_print_and_opname(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $maxLogId = (int) LogAktivitas::max('id_log');
        $maxOpnameId = (int) Opname::max('id_opname');
        $prevPcCounter = (int) KodeAsetCounter::where('prefix', 'PC')->value('last_number');
        $createdUnitIds = [];

        try {
            $this->actingAs($admin);

            // Register first PC unit
            $this->post('/admin/unit', [
                'id_alat' => 1,
                'prefix' => 'PC',
                'jumlah_unit' => 1,
                'nomor_seri' => 'SN-TEST-001',
                'kode_kelompok' => 'RPL1-M07',
                'lokasi' => 'Lab RPL 1 Test',
                'tahun_perolehan' => 2026,
                'kondisi' => 'baik',
                'status_unit' => 'tersedia',
            ])->assertRedirect('/admin/unit');

            $unit1 = AlatUnit::where('nomor_seri', 'SN-TEST-001')->firstOrFail();
            $createdUnitIds[] = $unit1->id_unit;
            $expected1 = sprintf('PC-%04d', $prevPcCounter + 1);
            $this->assertSame($expected1, $unit1->kode_aset);

            // Detail, QR print, and scan verification
            $this->get("/admin/unit/{$unit1->id_unit}")
                ->assertOk()
                ->assertSee($unit1->kode_aset)
                ->assertSee('data:image/svg+xml;base64,');

            $this->get('/admin/unit/print-labels?ids[]=' . $unit1->id_unit)
                ->assertOk()
                ->assertSee('SMK PGRI 2 PONOROGO')
                ->assertSee($unit1->kode_aset)
                ->assertSee('Meja RPL1-M07');

            $this->post('/admin/unit/scan-verify', [
                'kode_aset' => $unit1->kode_aset,
            ])->assertRedirect();

            $this->assertTrue((bool) $unit1->fresh()->label_terverifikasi);

            // Start opname, scan unit, finish opname
            $this->post('/admin/opname', [
                'lokasi' => 'Lab RPL 1 Test',
                'tgl_opname' => now()->toDateString(),
                'catatan' => 'Uji opname',
            ])->assertRedirect();

            $opname = Opname::where('id_opname', '>', $maxOpnameId)->firstOrFail();
            $this->get("/admin/opname/{$opname->id_opname}")->assertOk()->assertSee($unit1->kode_aset);

            $this->post("/admin/opname/{$opname->id_opname}/scan", [
                'kode_aset' => $unit1->kode_aset,
            ])->assertRedirect();

            $this->post("/admin/opname/{$opname->id_opname}/finish")->assertRedirect();
            $this->assertSame('selesai', $opname->fresh()->status);

            // Delete first unit, register second PC unit -> number MUST NOT be reused
            $this->delete("/admin/unit/{$unit1->id_unit}")->assertRedirect('/admin/unit');
            $this->assertNull(AlatUnit::find($unit1->id_unit));

            $this->post('/admin/unit', [
                'id_alat' => 1,
                'prefix' => 'PC',
                'jumlah_unit' => 1,
                'nomor_seri' => 'SN-TEST-002',
                'kode_kelompok' => 'RPL1-M07',
                'lokasi' => 'Lab RPL 1 Test',
                'tahun_perolehan' => 2026,
                'kondisi' => 'baik',
                'status_unit' => 'tersedia',
            ])->assertRedirect('/admin/unit');

            $unit2 = AlatUnit::where('nomor_seri', 'SN-TEST-002')->firstOrFail();
            $createdUnitIds[] = $unit2->id_unit;
            $expected2 = sprintf('PC-%04d', $prevPcCounter + 2);
            $this->assertSame($expected2, $unit2->kode_aset);

            // Batch register 3 units of same model (same factory barcode, 3 distinct generated asset codes) + PDF export
            $batchResp = $this->post('/admin/unit', [
                'id_alat' => 1,
                'prefix' => 'PC',
                'jumlah_unit' => 3,
                'kode_kelompok' => 'RPL1-M08',
                'lokasi' => 'Lab RPL 1 Test',
                'tahun_perolehan' => 2026,
                'kondisi' => 'baik',
                'status_unit' => 'tersedia',
            ]);
            $batchResp->assertRedirect('/admin/unit')->assertSessionHas('new_unit_ids');

            $batchUnits = AlatUnit::where('kode_kelompok', 'RPL1-M08')->orderBy('kode_aset')->get();
            $this->assertCount(3, $batchUnits);
            $createdUnitIds = array_merge($createdUnitIds, $batchUnits->pluck('id_unit')->all());

            $codes = $batchUnits->pluck('kode_aset')->all();
            $this->assertCount(3, array_unique($codes));
            $this->assertSame([
                sprintf('PC-%04d', $prevPcCounter + 3),
                sprintf('PC-%04d', $prevPcCounter + 4),
                sprintf('PC-%04d', $prevPcCounter + 5),
            ], $codes);

            $pdfQuery = http_build_query(['ids' => $batchUnits->pluck('id_unit')->all()]);
            $pdfResponse = $this->get('/admin/unit/pdf-labels?' . $pdfQuery);
            $pdfResponse->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-1.4', $pdfResponse->getContent());
        } finally {
            Opname::where('id_opname', '>', $maxOpnameId)->delete();
            AlatUnit::whereIn('id_unit', $createdUnitIds)->delete();
            KodeAsetCounter::where('prefix', 'PC')->update(['last_number' => $prevPcCounter]);
            LogAktivitas::where('id_log', '>', $maxLogId)->delete();
        }
    }

    public function test_admin_laporan_and_sql_backup(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $petugas = User::where('role', 'petugas')->firstOrFail();
        $maxLogId = (int) LogAktivitas::max('id_log');
        $backupService = app(DatabaseBackupService::class);
        $beforeBackups = collect($backupService->listBackups())->pluck('name')->all();

        try {
            // Non-admin blocked from laporan & backup
            $this->actingAs($petugas);
            $this->get('/admin/laporan')->assertForbidden();
            $this->get('/admin/backup')->assertForbidden();

            $this->actingAs($admin);

            // Laporan peminjaman, inventaris, print & CSV export
            $this->get('/admin/laporan?jenis=peminjaman')
                ->assertOk()
                ->assertSee('Laporan Peminjaman');

            $this->get('/admin/laporan?jenis=inventaris')
                ->assertOk()
                ->assertSee('Laptop Praktik');

            $this->get('/admin/laporan/print?jenis=peminjaman')
                ->assertOk()
                ->assertSee('SMK PGRI 2 PONOROGO');

            $csvResp = $this->get('/admin/laporan/export-csv?jenis=inventaris');
            $csvResp->assertOk();
            $this->assertStringContainsString('text/csv', (string) $csvResp->headers->get('Content-Type'));
            $this->assertStringContainsString('Laptop Praktik', $csvResp->streamedContent());

            // Backup page, download-now, store, download, and delete
            $this->get('/admin/backup')
                ->assertOk()
                ->assertSee('Backup & Restore Database');

            $dlNow = $this->get('/admin/backup/download-now');
            $dlNow->assertOk();
            $this->assertStringContainsString('CREATE TABLE `alat`', $dlNow->getContent());
            $this->assertStringContainsString('v_inventaris_alat', $dlNow->getContent());

            $this->post('/admin/backup')->assertRedirect()->assertSessionHas('success');

            $afterBackups = collect($backupService->listBackups())->pluck('name')->all();
            $createdFiles = array_values(array_diff($afterBackups, $beforeBackups));
            $this->assertNotEmpty($createdFiles);

            $file = $createdFiles[0];
            $this->get("/admin/backup/{$file}/download")->assertOk();
            $this->delete("/admin/backup/{$file}")->assertRedirect()->assertSessionHas('success');
        } finally {
            $afterBackups = collect($backupService->listBackups())->pluck('name')->all();
            foreach (array_diff($afterBackups, $beforeBackups) as $leftover) {
                $path = $backupService->resolveBackupPath($leftover);
                if (File::exists($path)) {
                    File::delete($path);
                }
            }
            LogAktivitas::where('id_log', '>', $maxLogId)->delete();
        }
    }
}
