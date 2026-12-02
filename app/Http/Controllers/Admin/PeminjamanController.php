<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatUnit;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\PeminjamanUnit;
use App\Models\Pengembalian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $query = DB::table('v_laporan_peminjaman as v')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'v.id_peminjaman')
            ->join('alat as a', 'a.id_alat', '=', 'p.id_alat')
            ->leftJoin('users as pt', 'pt.id_user', '=', 'p.id_petugas')
            ->leftJoin('pengembalian as pg', 'pg.id_peminjaman', '=', 'v.id_peminjaman')
            ->select(
                'v.*',
                'a.kode_alat',
                'p.tgl_pengajuan',
                'p.catatan as catatan_peminjaman',
                'pt.nama_lengkap as nama_petugas',
                'pg.kondisi_kembali',
                'pg.hari_terlambat',
                'pg.catatan as catatan_pengembalian'
            );

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('v.nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('v.nama_alat', 'like', "%{$search}%")
                    ->orWhere('a.kode_alat', 'like', "%{$search}%")
                    ->orWhere('v.nama_kategori', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('v.status', $status);
        }

        if ($dari !== null && $dari !== '') {
            $query->whereDate('v.tgl_pinjam', '>=', $dari);
        }

        if ($sampai !== null && $sampai !== '') {
            $query->whereDate('v.tgl_pinjam', '<=', $sampai);
        }

        $peminjamanList = $query->orderByDesc('v.id_peminjaman')->paginate(10)->withQueryString();

        $loanIds = $peminjamanList->pluck('id_peminjaman')->all();
        $attachedUnits = $loanIds === []
            ? collect()
            : DB::table('peminjaman_unit as pu')
                ->join('alat_unit as au', 'au.id_unit', '=', 'pu.id_unit')
                ->whereIn('pu.id_peminjaman', $loanIds)
                ->select('pu.id_peminjaman', 'au.id_unit', 'au.kode_aset', 'au.status_unit', 'pu.kondisi_kembali')
                ->orderBy('au.kode_aset')
                ->get()
                ->groupBy('id_peminjaman');

        $ringkasan = DB::table('v_laporan_peminjaman')
            ->selectRaw("
                COUNT(*) AS total_transaksi,
                SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) AS disetujui,
                SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS ditolak,
                SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) AS dikembalikan,
                COALESCE(SUM(denda), 0) AS total_denda
            ")
            ->first();

        return view('admin.peminjaman.index', compact(
            'peminjamanList',
            'attachedUnits',
            'ringkasan',
            'search',
            'status',
            'dari',
            'sampai'
        ));
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        $result = DB::select('CALL sp_setujui_peminjaman(?, ?)', [
            $id,
            $request->user()->id_user,
        ]);

        $message = $result[0]->hasil ?? 'Proses persetujuan selesai.';
        $isSuccess = str_starts_with($message, 'BERHASIL');

        if ($isSuccess) {
            $unitIds = PeminjamanUnit::where('id_peminjaman', $id)->pluck('id_unit');
            if ($unitIds->isNotEmpty()) {
                AlatUnit::whereIn('id_unit', $unitIds)->update(['status_unit' => 'dipinjam']);
            }
        }

        return back()->with($isSuccess ? 'success' : 'error', $message);
    }

    public function attachUnit(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'kode_aset' => ['required', 'string', 'max:25'],
        ]);

        $peminjaman = Peminjaman::findOrFail($id);
        if (! in_array($peminjaman->status, ['menunggu', 'disetujui'], true)) {
            return back()->with('error', 'Unit hanya dapat dipindai untuk peminjaman berstatus menunggu atau disetujui.');
        }

        $kode = strtoupper(trim($validated['kode_aset']));
        $unit = AlatUnit::where('kode_aset', $kode)->first();

        if (! $unit) {
            return back()->with('error', "Unit dengan kode aset \"{$kode}\" tidak ditemukan.");
        }

        if ($unit->id_alat !== $peminjaman->id_alat) {
            return back()->with('error', "Unit {$kode} tidak sesuai dengan model alat pada peminjaman #{$id}.");
        }

        if ($unit->status_unit !== 'tersedia') {
            return back()->with('error', "Unit {$kode} sedang berstatus '{$unit->status_unit}' dan tidak tersedia.");
        }

        $currentCount = PeminjamanUnit::where('id_peminjaman', $id)->count();
        if ($currentCount >= $peminjaman->jumlah) {
            return back()->with('error', "Jumlah unit yang ditautkan ke peminjaman #{$id} sudah mencapai batas ({$peminjaman->jumlah}).");
        }

        $already = PeminjamanUnit::where('id_peminjaman', $id)->where('id_unit', $unit->id_unit)->exists();
        if ($already) {
            return back()->with('error', "Unit {$kode} sudah tertaut pada peminjaman #{$id}.");
        }

        PeminjamanUnit::create([
            'id_peminjaman' => $id,
            'id_unit' => $unit->id_unit,
        ]);

        if ($peminjaman->status === 'disetujui') {
            $unit->update(['status_unit' => 'dipinjam']);
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'SCAN UNIT PEMINJAMAN',
            "Menautkan unit {$unit->kode_aset} ke peminjaman #{$id}"
        );

        return back()->with('success', "Unit {$unit->kode_aset} berhasil ditautkan ke peminjaman #{$id}.");
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::select('CALL sp_tolak_peminjaman(?, ?, ?)', [
            $id,
            $request->user()->id_user,
            $validated['catatan'] ?? null,
        ]);

        $message = $result[0]->hasil ?? 'Proses penolakan selesai.';
        $isSuccess = str_starts_with($message, 'BERHASIL');

        return back()->with($isSuccess ? 'success' : 'error', $message);
    }

    public function returnItem(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'tgl_kembali' => ['required', 'date'],
            'kondisi_kembali' => ['required', Rule::in(['baik', 'rusak ringan', 'rusak berat'])],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::select('CALL sp_proses_pengembalian(?, ?, ?, ?)', [
            $id,
            $request->user()->id_user,
            $validated['tgl_kembali'],
            $validated['kondisi_kembali'],
        ]);

        $row = $result[0] ?? null;

        if ($row && isset($row->hasil)) {
            return back()->with('error', $row->hasil);
        }

        if (! empty($validated['catatan'])) {
            Pengembalian::where('id_peminjaman', $id)->update([
                'catatan' => $validated['catatan'],
            ]);
        }

        $linkedUnitIds = PeminjamanUnit::where('id_peminjaman', $id)->pluck('id_unit');
        if ($linkedUnitIds->isNotEmpty()) {
            PeminjamanUnit::where('id_peminjaman', $id)->update([
                'kondisi_kembali' => $validated['kondisi_kembali'],
            ]);
            AlatUnit::whereIn('id_unit', $linkedUnitIds)->update([
                'status_unit' => 'tersedia',
                'kondisi' => $validated['kondisi_kembali'],
            ]);
        }

        $terlambat = (int) ($row->hari_terlambat ?? 0);
        $denda = number_format((float) ($row->denda ?? 0), 0, ',', '.');

        return redirect()
            ->route('admin.peminjaman.nota', $id)
            ->with(
                'success',
                "Pengembalian peminjaman #{$id} berhasil diproses. Terlambat: {$terlambat} hari, Denda: Rp {$denda}."
            );
    }

    public function nota(int $id): View
    {
        $peminjaman = Peminjaman::with([
            'peminjam',
            'petugas',
            'alat.kategori',
            'pengembalian.petugas',
            'peminjamanUnits.unit',
        ])->findOrFail($id);

        if ($peminjaman->status !== 'dikembalikan' || ! $peminjaman->pengembalian) {
            abort(404, 'Nota pengembalian hanya tersedia untuk peminjaman yang sudah dikembalikan.');
        }

        return view('admin.peminjaman.nota', [
            'peminjaman' => $peminjaman,
            'pengembalian' => $peminjaman->pengembalian,
        ]);
    }
}
