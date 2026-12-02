<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id_user;

        $pinjamAktif = (int) (DB::selectOne('SELECT fn_pinjam_aktif(?) AS aktif', [$userId])->aktif ?? 0);

        $statusCounts = Peminjaman::where('id_user', $userId)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalDenda = (float) DB::table('pengembalian as pg')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'pg.id_peminjaman')
            ->where('p.id_user', $userId)
            ->sum('pg.denda');

        $peminjamanAktif = Peminjaman::with(['alat.kategori', 'peminjamanUnits.unit'])
            ->where('id_user', $userId)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->orderByDesc('id_peminjaman')
            ->get()
            ->each(function (Peminjaman $item): void {
                if ($item->status === 'disetujui' && $item->tgl_kembali_rencana->lt(today())) {
                    $hari = (int) $item->tgl_kembali_rencana->startOfDay()->diffInDays(today());
                    $item->hari_terlambat = max(0, $hari);
                    $item->estimasi_denda = $item->hari_terlambat * 2000 * (int) $item->jumlah;
                } else {
                    $item->hari_terlambat = 0;
                    $item->estimasi_denda = 0;
                }
            });

        $alatTersedia = DB::table('v_inventaris_alat as v')
            ->join('alat as a', 'a.id_alat', '=', 'v.id_alat')
            ->join('kategori as k', 'k.id_kategori', '=', 'a.id_kategori')
            ->select('v.*', 'k.warna_label')
            ->where('v.stok_tersedia', '>', 0)
            ->where('v.kondisi', '!=', 'rusak berat')
            ->orderBy('v.nama_alat')
            ->limit(6)
            ->get();

        return view('peminjam.dashboard', [
            'pinjamAktif' => $pinjamAktif,
            'statusCounts' => $statusCounts,
            'totalDenda' => $totalDenda,
            'peminjamanAktif' => $peminjamanAktif,
            'alatTersedia' => $alatTersedia,
        ]);
    }
}
