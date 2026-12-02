<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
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
            $siswa1 = User::where('username', 'siswa1')->firstOrFail();
            $aktifAwal = (int) (DB::selectOne('SELECT fn_pinjam_aktif(?) AS aktif', [$siswa1->id_user])->aktif ?? 0);

            $this->post('/login', [
                'username' => 'siswa1',
                'password' => 'siswa123',
            ])->assertRedirect('/peminjam/dashboard');

            $this->get('/peminjam/dashboard')
                ->assertOk()
                ->assertSee('Selamat datang, Siti Aminah')
                ->assertSee("{$aktifAwal} / 3");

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

            // Top up siswa1 temporarily to 3 active loans so quota-limit error is always exercised
            for ($i = $aktifAwal; $i < 3; $i++) {
                DB::select('CALL sp_ajukan_peminjaman(?, ?, ?, ?, ?)', [
                    $siswa1->id_user,
                    1,
                    1,
                    now()->toDateString(),
                    now()->addDays(2)->toDateString(),
                ]);
            }

            // Quota limit check for siswa1 (3/3 active)
            $this->post('/peminjam/peminjaman', [
                'id_alat' => 1,
                'jumlah' => 1,
                'tgl_pinjam' => now()->toDateString(),
                'tgl_kembali_rencana' => now()->addDays(2)->toDateString(),
            ])->assertRedirect()->assertSessionHas('error');

            // Switch to siswa2 -> submit & cancel a loan via sp_ajukan_peminjaman (ensure < 3 active)
            $siswa2 = User::where('username', 'siswa2')->firstOrFail();
            $this->actingAs($siswa2);

            $this->post('/peminjam/peminjaman', [
                'id_alat' => 1,
                'jumlah' => 1,
                'tgl_pinjam' => now()->toDateString(),
                'tgl_kembali_rencana' => now()->addDays(2)->toDateString(),
                'catatan' => 'Uji ajuan siswa2',
            ])->assertRedirect('/peminjam/peminjaman')->assertSessionHas('success');

            $newLoan = Peminjaman::where('id_peminjaman', '>', $maxPinjamId)
                ->where('id_user', $siswa2->id_user)
                ->firstOrFail();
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

    public function test_petugas_return_redirects_to_nota_with_fine_details(): void
    {
        $petugas = User::where('username', 'petugas1')->firstOrFail();
        $siswa2 = User::where('username', 'siswa2')->firstOrFail();
        $maxLogId = (int) LogAktivitas::max('id_log');
        $maxPinjamId = (int) Peminjaman::max('id_peminjaman');
        $maxKembaliId = (int) Pengembalian::max('id_pengembalian');

        try {
            $this->actingAs($petugas);

            // Existing returned loan #1 nota is viewable
            $this->get('/admin/peminjaman/1/nota')
                ->assertOk()
                ->assertSee('NOTA-KMB-0001')
                ->assertSee('Andi Pratama')
                ->assertSee('Router MikroTik');

            // Create + approve + return a test loan 3 days late (1 unit * 3 days * 2000 = Rp 6.000)
            $tglPinjam = now()->subDays(5)->toDateString();
            $tglRencana = now()->subDays(3)->toDateString();
            $tglKembali = now()->toDateString();

            $created = DB::select('CALL sp_ajukan_peminjaman(?, ?, ?, ?, ?)', [
                $siswa2->id_user,
                1,
                1,
                $tglPinjam,
                $tglRencana,
            ]);
            $loanId = (int) $created[0]->id_peminjaman;

            DB::select('CALL sp_setujui_peminjaman(?, ?)', [$loanId, $petugas->id_user]);

            $this->post("/admin/peminjaman/{$loanId}/return", [
                'tgl_kembali' => $tglKembali,
                'kondisi_kembali' => 'baik',
                'catatan' => 'Kembali lengkap',
            ])->assertRedirect("/admin/peminjaman/{$loanId}/nota");

            $this->get("/admin/peminjaman/{$loanId}/nota")
                ->assertOk()
                ->assertSee('TERLAMBAT (3 hari)')
                ->assertSee('Rp 6.000')
                ->assertSee('Kembali lengkap')
                ->assertSee('Andi Pratama')
                ->assertSee('Budi Petugas');
        } finally {
            Pengembalian::where('id_pengembalian', '>', $maxKembaliId)->delete();
            Peminjaman::where('id_peminjaman', '>', $maxPinjamId)->delete();
            LogAktivitas::where('id_log', '>', $maxLogId)->delete();
        }
    }
}
