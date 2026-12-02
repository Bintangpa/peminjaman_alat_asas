<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleDashboardsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.database', 'db_peminjaman_alat');
        DB::purge('mysql');
    }

    public function test_petugas_can_login_and_access_petugas_pages_only(): void
    {
        $maxLogId = (int) LogAktivitas::max('id_log');

        try {
            $this->post('/login', [
                'username' => 'petugas1',
                'password' => 'petugas123',
            ])->assertRedirect('/petugas/dashboard');

            $this->assertAuthenticated();

            $this->get('/petugas/dashboard')
                ->assertOk()
                ->assertSee('Selamat datang, Budi Petugas');

            // Operational routes shared with petugas
            $this->get('/admin/peminjaman')->assertOk();
            $this->get('/admin/unit')->assertOk();
            $this->get('/admin/opname')->assertOk();

            // Admin-only and Peminjam-only routes must be blocked
            $this->get('/admin/dashboard')->assertForbidden();
            $this->get('/admin/users')->assertForbidden();
            $this->get('/peminjam/dashboard')->assertForbidden();
        } finally {
            LogAktivitas::where('id_log', '>', $maxLogId)->delete();
        }
    }

    public function test_siswa_peminjam_can_login_view_pages_and_submit_loan(): void
    {
        $maxLogId = (int) LogAktivitas::max('id_log');
        $maxPinjamId = (int) Peminjaman::max('id_peminjaman');

        try {
            // Login as siswa1 (has 3 active loans in sample DB)
            $this->post('/login', [
                'username' => 'siswa1',
                'password' => 'siswa123',
            ])->assertRedirect('/peminjam/dashboard');

            $this->get('/peminjam/dashboard')
                ->assertOk()
                ->assertSee('Selamat datang, Siti Aminah')
                ->assertSee('3 / 3');

            $this->get('/peminjam/katalog')
                ->assertOk()
                ->assertSee('Laptop Praktik');

            $this->get('/peminjam/peminjaman')
                ->assertOk()
                ->assertSee('Daftar Pengajuan');

            // Cannot access admin or petugas routes
            $this->get('/admin/dashboard')->assertForbidden();
            $this->get('/petugas/dashboard')->assertForbidden();
            $this->get('/admin/peminjaman')->assertForbidden();

            // Quota limit check for siswa1 (3/3 active)
            $this->post('/peminjam/peminjaman', [
                'id_alat' => 1,
                'jumlah' => 1,
                'tgl_pinjam' => now()->toDateString(),
                'tgl_kembali_rencana' => now()->addDays(2)->toDateString(),
            ])->assertRedirect()->assertSessionHas('error');

            // Switch to siswa2 (1 active loan) -> can submit & cancel a loan via sp_ajukan_peminjaman
            $siswa2 = User::where('username', 'siswa2')->firstOrFail();
            $this->actingAs($siswa2);

            $this->post('/peminjam/peminjaman', [
                'id_alat' => 1,
                'jumlah' => 1,
                'tgl_pinjam' => now()->toDateString(),
                'tgl_kembali_rencana' => now()->addDays(2)->toDateString(),
                'catatan' => 'Uji ajuan siswa2',
            ])->assertRedirect('/peminjam/peminjaman')->assertSessionHas('success');

            $newLoan = Peminjaman::where('id_peminjaman', '>', $maxPinjamId)->firstOrFail();
            $this->assertSame('menunggu', $newLoan->status);
            $this->assertSame('Uji ajuan siswa2', $newLoan->catatan);

            $this->delete("/peminjam/peminjaman/{$newLoan->id_peminjaman}")
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertNull(Peminjaman::find($newLoan->id_peminjaman));
        } finally {
            Peminjaman::where('id_peminjaman', '>', $maxPinjamId)->delete();
            LogAktivitas::where('id_log', '>', $maxLogId)->delete();
        }
    }
}
