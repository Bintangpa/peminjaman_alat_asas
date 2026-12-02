<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\AlatUnit;
use App\Models\Opname;
use App\Models\Peminjaman;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statusCounts = Peminjaman::selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $peminjamanMenunggu = Peminjaman::with(['peminjam', 'alat.kategori'])
            ->where('status', 'menunggu')
            ->orderBy('tgl_pengajuan')
            ->limit(6)
            ->get();

        $peminjamanHariIni = Peminjaman::whereDate('tgl_pinjam', now()->toDateString())->count();

        $peminjamanTerlambat = Peminjaman::with(['peminjam', 'alat'])
            ->where('status', 'disetujui')
            ->whereDate('tgl_kembali_rencana', '<', now()->toDateString())
            ->orderBy('tgl_kembali_rencana')
            ->limit(6)
            ->get()
            ->each(function (Peminjaman $peminjaman): void {
                $hari = (int) $peminjaman->tgl_kembali_rencana->startOfDay()->diffInDays(now()->startOfDay());
                $peminjaman->hari_terlambat = max(0, $hari);
                $peminjaman->estimasi_denda = $peminjaman->hari_terlambat * 2000 * (int) $peminjaman->jumlah;
            });

        $unitSummary = AlatUnit::selectRaw('
            COUNT(*) AS total_unit,
            SUM(CASE WHEN label_terverifikasi = 1 THEN 1 ELSE 0 END) AS terverifikasi,
            SUM(CASE WHEN label_terverifikasi = 0 THEN 1 ELSE 0 END) AS belum_verifikasi,
            SUM(CASE WHEN status_unit = "hilang" THEN 1 ELSE 0 END) AS unit_hilang
        ')->first();

        $unitBelumVerifikasi = AlatUnit::with('alat')
            ->where('label_terverifikasi', 0)
            ->orderByDesc('id_unit')
            ->limit(6)
            ->get();

        $opnameBerjalan = Opname::with('petugas')
            ->withCount([
                'details',
                'details as terpindai_count' => fn ($q) => $q->where('status_scan', 'terpindai'),
                'details as hilang_count' => fn ($q) => $q->where('status_scan', 'hilang'),
                'details as salah_tempat_count' => fn ($q) => $q->where('status_scan', 'salah_tempat'),
            ])
            ->where('status', 'berjalan')
            ->orderByDesc('id_opname')
            ->limit(5)
            ->get();

        return view('petugas.dashboard', [
            'statusCounts' => $statusCounts,
            'peminjamanMenunggu' => $peminjamanMenunggu,
            'peminjamanHariIni' => $peminjamanHariIni,
            'peminjamanTerlambat' => $peminjamanTerlambat,
            'unitSummary' => $unitSummary,
            'unitBelumVerifikasi' => $unitBelumVerifikasi,
            'opnameBerjalan' => $opnameBerjalan,
        ]);
    }
}
