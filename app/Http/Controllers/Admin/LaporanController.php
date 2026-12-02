<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $jenis = $request->query('jenis', 'peminjaman');
        if (! in_array($jenis, ['peminjaman', 'inventaris'], true)) {
            $jenis = 'peminjaman';
        }

        $status = $request->query('status');
        $kategoriId = $request->query('kategori');
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $kategoris = Kategori::orderBy('nama_kategori')->get();

        if ($jenis === 'inventaris') {
            $rows = $this->queryInventaris($kategoriId);
            $summary = [
                'total_jenis' => $rows->count(),
                'stok_tersedia' => $rows->sum('stok_tersedia'),
                'sedang_dipinjam' => $rows->sum('sedang_dipinjam'),
                'total_aset' => $rows->sum('total_aset'),
                'total_unit_berlabel' => $rows->sum('total_unit_berlabel'),
            ];
        } else {
            $rows = $this->queryPeminjaman($status, $kategoriId, $dari, $sampai);
            $summary = [
                'total_transaksi' => $rows->count(),
                'total_unit_pinjam' => $rows->sum('jumlah'),
                'dikembalikan' => $rows->where('status', 'dikembalikan')->count(),
                'disetujui' => $rows->where('status', 'disetujui')->count(),
                'total_denda' => $rows->sum('denda'),
            ];
        }

        return view('admin.laporan.index', compact(
            'jenis',
            'rows',
            'summary',
            'kategoris',
            'status',
            'kategoriId',
            'dari',
            'sampai'
        ));
    }

    public function print(Request $request): View
    {
        $jenis = $request->query('jenis', 'peminjaman');
        if (! in_array($jenis, ['peminjaman', 'inventaris'], true)) {
            $jenis = 'peminjaman';
        }

        $status = $request->query('status');
        $kategoriId = $request->query('kategori');
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $rows = $jenis === 'inventaris'
            ? $this->queryInventaris($kategoriId)
            : $this->queryPeminjaman($status, $kategoriId, $dari, $sampai);

        return view('admin.laporan.print', compact(
            'jenis',
            'rows',
            'status',
            'kategoriId',
            'dari',
            'sampai'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $jenis = $request->query('jenis', 'peminjaman');
        if (! in_array($jenis, ['peminjaman', 'inventaris'], true)) {
            $jenis = 'peminjaman';
        }

        $status = $request->query('status');
        $kategoriId = $request->query('kategori');
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $rows = $jenis === 'inventaris'
            ? $this->queryInventaris($kategoriId)
            : $this->queryPeminjaman($status, $kategoriId, $dari, $sampai);

        $filename = sprintf('laporan_%s_%s.csv', $jenis, now()->format('Ymd_His'));

        LogAktivitas::catat(
            $request->user()->id_user,
            'EKSPOR LAPORAN CSV',
            "Mengekspor laporan {$jenis} ({$rows->count()} baris)"
        );

        return response()->streamDownload(function () use ($jenis, $rows): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            if ($jenis === 'inventaris') {
                fputcsv($out, ['Kode Alat', 'Barcode Pabrik', 'Nama Alat', 'Kategori', 'Kondisi', 'Stok Tersedia', 'Sedang Dipinjam', 'Total Aset', 'Unit Berlabel']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->kode_alat,
                        $r->barcode ?? '-',
                        $r->nama_alat,
                        $r->nama_kategori,
                        $r->kondisi,
                        $r->stok_tersedia,
                        $r->sedang_dipinjam,
                        $r->total_aset,
                        $r->total_unit_berlabel,
                    ]);
                }
            } else {
                fputcsv($out, ['ID', 'Peminjam', 'Kode Alat', 'Nama Alat', 'Kategori', 'Jumlah', 'Tgl Pinjam', 'Rencana Kembali', 'Tgl Kembali', 'Hari Terlambat', 'Denda', 'Status']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id_peminjaman,
                        $r->nama_peminjam,
                        $r->kode_alat,
                        $r->nama_alat,
                        $r->nama_kategori,
                        $r->jumlah,
                        $r->tgl_pinjam,
                        $r->tgl_kembali_rencana,
                        $r->tgl_kembali ?? '-',
                        $r->hari_terlambat ?? 0,
                        $r->denda,
                        $r->status,
                    ]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function queryPeminjaman(?string $status, mixed $kategoriId, ?string $dari, ?string $sampai): Collection
    {
        return DB::table('v_laporan_peminjaman as v')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'v.id_peminjaman')
            ->join('alat as a', 'a.id_alat', '=', 'p.id_alat')
            ->leftJoin('pengembalian as pg', 'pg.id_peminjaman', '=', 'v.id_peminjaman')
            ->select(
                'v.*',
                'a.kode_alat',
                'a.id_kategori',
                'pg.hari_terlambat',
                'pg.kondisi_kembali'
            )
            ->when($status !== null && $status !== '', fn ($q) => $q->where('v.status', $status))
            ->when($kategoriId !== null && $kategoriId !== '', fn ($q) => $q->where('a.id_kategori', (int) $kategoriId))
            ->when($dari !== null && $dari !== '', fn ($q) => $q->whereDate('v.tgl_pinjam', '>=', $dari))
            ->when($sampai !== null && $sampai !== '', fn ($q) => $q->whereDate('v.tgl_pinjam', '<=', $sampai))
            ->orderByDesc('v.id_peminjaman')
            ->get();
    }

    private function queryInventaris(mixed $kategoriId): Collection
    {
        $unitCounts = DB::table('alat_unit')
            ->selectRaw('id_alat, COUNT(*) AS total_unit_berlabel')
            ->groupBy('id_alat');

        return DB::table('v_inventaris_alat as v')
            ->join('alat as a', 'a.id_alat', '=', 'v.id_alat')
            ->leftJoinSub($unitCounts, 'uc', 'uc.id_alat', '=', 'v.id_alat')
            ->select('v.*', 'a.id_kategori', DB::raw('COALESCE(uc.total_unit_berlabel, 0) AS total_unit_berlabel'))
            ->when($kategoriId !== null && $kategoriId !== '', fn ($q) => $q->where('a.id_kategori', (int) $kategoriId))
            ->orderBy('v.kode_alat')
            ->get();
    }
}
