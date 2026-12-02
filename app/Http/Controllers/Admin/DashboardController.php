<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\AlatUnit;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $inventarisSummary = DB::table('v_inventaris_alat')
            ->selectRaw('
                COUNT(*) AS total_jenis_alat,
                COALESCE(SUM(stok_tersedia), 0) AS total_stok_tersedia,
                COALESCE(SUM(sedang_dipinjam), 0) AS total_sedang_dipinjam,
                COALESCE(SUM(total_aset), 0) AS total_aset
            ')
            ->first();

        $alatRusakCount = Alat::where('kondisi', '!=', 'baik')->count();

        $stokMenipis = DB::table('v_inventaris_alat')
            ->where('stok_tersedia', '<=', 3)
            ->orderBy('stok_tersedia')
            ->orderBy('nama_alat')
            ->limit(6)
            ->get();

        $statusCounts = Peminjaman::selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $peminjamanMenunggu = Peminjaman::with(['peminjam', 'alat.kategori'])
            ->where('status', 'menunggu')
            ->orderBy('tgl_pengajuan')
            ->limit(6)
            ->get();

        $peminjamanTerlambat = DB::table('peminjaman as p')
            ->join('users as u', 'u.id_user', '=', 'p.id_user')
            ->join('alat as a', 'a.id_alat', '=', 'p.id_alat')
            ->where('p.status', 'disetujui')
            ->whereRaw('p.tgl_kembali_rencana < CURDATE()')
            ->selectRaw('
                p.id_peminjaman,
                u.nama_lengkap as nama_peminjam,
                u.username,
                a.nama_alat,
                a.kode_alat,
                p.jumlah,
                p.tgl_kembali_rencana,
                DATEDIFF(CURDATE(), p.tgl_kembali_rencana) AS hari_terlambat,
                fn_hitung_denda(p.tgl_kembali_rencana, CURDATE(), p.jumlah) AS estimasi_denda
            ')
            ->orderBy('p.tgl_kembali_rencana')
            ->get();

        $rekapPeminjam = DB::table('users as u')
            ->leftJoin('peminjaman as p', 'p.id_user', '=', 'u.id_user')
            ->leftJoin('pengembalian as pg', 'pg.id_peminjaman', '=', 'p.id_peminjaman')
            ->where('u.role', 'peminjam')
            ->groupBy('u.id_user', 'u.nama_lengkap', 'u.username', 'u.status')
            ->selectRaw('
                u.id_user,
                u.nama_lengkap,
                u.username,
                u.status,
                COUNT(p.id_peminjaman) AS total_peminjaman,
                fn_pinjam_aktif(u.id_user) AS pinjam_aktif,
                COALESCE(SUM(pg.denda), 0) AS total_denda
            ')
            ->orderByDesc('total_peminjaman')
            ->orderBy('u.nama_lengkap')
            ->get();

        $totalDenda = (float) Pengembalian::sum('denda');
        $totalPengembalian = Pengembalian::count();

        $totalKategori = Kategori::count();
        $kategoriRingkasan = Kategori::withCount('alat')
            ->withSum('alat', 'stok')
            ->orderBy('nama_kategori')
            ->get();

        $userStats = [
            'total' => User::count(),
            'aktif' => User::where('status', 'aktif')->count(),
            'admin' => User::where('role', 'admin')->count(),
            'petugas' => User::where('role', 'petugas')->count(),
            'peminjam' => User::where('role', 'peminjam')->count(),
        ];

        $laporanTerbaru = DB::table('v_laporan_peminjaman')
            ->orderByDesc('id_peminjaman')
            ->limit(6)
            ->get();

        $logTerbaru = LogAktivitas::with('user')
            ->orderByDesc('waktu')
            ->orderByDesc('id_log')
            ->limit(8)
            ->get();

        $unitSummary = AlatUnit::selectRaw('
            COUNT(*) AS total_unit,
            SUM(CASE WHEN label_terverifikasi = 1 THEN 1 ELSE 0 END) AS terverifikasi,
            SUM(CASE WHEN label_terverifikasi = 0 THEN 1 ELSE 0 END) AS belum_verifikasi
        ')->first();

        return view('admin.dashboard', [
            'inventarisSummary' => $inventarisSummary,
            'alatRusakCount' => $alatRusakCount,
            'stokMenipis' => $stokMenipis,
            'statusCounts' => $statusCounts,
            'peminjamanMenunggu' => $peminjamanMenunggu,
            'peminjamanTerlambat' => $peminjamanTerlambat,
            'rekapPeminjam' => $rekapPeminjam,
            'totalDenda' => $totalDenda,
            'totalPengembalian' => $totalPengembalian,
            'totalKategori' => $totalKategori,
            'kategoriRingkasan' => $kategoriRingkasan,
            'userStats' => $userStats,
            'laporanTerbaru' => $laporanTerbaru,
            'logTerbaru' => $logTerbaru,
            'unitSummary' => $unitSummary,
        ]);
    }
}
