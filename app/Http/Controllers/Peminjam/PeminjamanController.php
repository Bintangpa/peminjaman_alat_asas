<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id_user;
        $status = $request->query('status');

        $pinjamAktif = (int) (DB::selectOne('SELECT fn_pinjam_aktif(?) AS aktif', [$userId])->aktif ?? 0);

        $peminjamanList = Peminjaman::with(['alat.kategori', 'petugas', 'pengembalian', 'peminjamanUnits.unit'])
            ->where('id_user', $userId)
            ->when($status !== null && $status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id_peminjaman')
            ->paginate(10)
            ->withQueryString();

        $alatTersedia = Alat::where('stok', '>', 0)
            ->where('kondisi', '!=', 'rusak berat')
            ->orderBy('nama_alat')
            ->get();

        return view('peminjam.peminjaman.index', compact(
            'peminjamanList',
            'pinjamAktif',
            'alatTersedia',
            'status'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_alat' => ['required', 'integer', 'exists:alat,id_alat'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tgl_pinjam' => ['required', 'date'],
            'tgl_kembali_rencana' => ['required', 'date', 'after_or_equal:tgl_pinjam'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'tgl_kembali_rencana.after_or_equal' => 'Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.',
        ]);

        $alat = Alat::findOrFail($validated['id_alat']);

        if ($alat->kondisi === 'rusak berat') {
            return back()->withInput()->with('error', "Alat \"{$alat->nama_alat}\" sedang rusak berat dan tidak dapat dipinjam.");
        }

        if ($alat->stok < (int) $validated['jumlah']) {
            return back()->withInput()->with('error', "Stok \"{$alat->nama_alat}\" tidak mencukupi (tersedia: {$alat->stok}).");
        }

        try {
            $result = DB::select('CALL sp_ajukan_peminjaman(?, ?, ?, ?, ?)', [
                $request->user()->id_user,
                $alat->id_alat,
                (int) $validated['jumlah'],
                $validated['tgl_pinjam'],
                $validated['tgl_kembali_rencana'],
            ]);
        } catch (QueryException $e) {
            $msg = str_contains($e->getMessage(), 'Maksimal 3 peminjaman aktif')
                ? 'Pengajuan ditolak: Maksimal 3 peminjaman aktif (status menunggu atau disetujui).'
                : 'Gagal mengajukan peminjaman: ' . $e->getMessage();

            return back()->withInput()->with('error', $msg);
        }

        $idPeminjaman = $result[0]->id_peminjaman ?? null;
        if ($idPeminjaman && ! empty($validated['catatan'])) {
            Peminjaman::where('id_peminjaman', $idPeminjaman)->update([
                'catatan' => $validated['catatan'],
            ]);
        }

        return redirect()->route('peminjam.peminjaman.index')
            ->with('success', "Pengajuan peminjaman #{$idPeminjaman} untuk \"{$alat->nama_alat}\" berhasil dikirim dan menunggu persetujuan petugas.");
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $peminjaman = Peminjaman::where('id_peminjaman', $id)
            ->where('id_user', $request->user()->id_user)
            ->firstOrFail();

        if ($peminjaman->status !== 'menunggu') {
            return back()->with('error', 'Hanya pengajuan berstatus menunggu yang dapat dibatalkan.');
        }

        $peminjaman->delete();

        LogAktivitas::catat(
            $request->user()->id_user,
            'BATAL PENGAJUAN PEMINJAMAN',
            "Peminjam membatalkan pengajuan peminjaman #{$id}"
        );

        return back()->with('success', "Pengajuan peminjaman #{$id} berhasil dibatalkan.");
    }
}
