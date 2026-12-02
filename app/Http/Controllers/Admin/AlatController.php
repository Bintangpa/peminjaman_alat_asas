<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\KodeAsetCounter;
use App\Models\LogAktivitas;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlatController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori');
        $kondisi = $request->query('kondisi');

        $unitCountsSub = DB::table('alat_unit')
            ->selectRaw("
                id_alat,
                COUNT(*) AS total_unit_berlabel,
                SUM(CASE WHEN label_terverifikasi = 1 THEN 1 ELSE 0 END) AS unit_terverifikasi
            ")
            ->groupBy('id_alat');

        $query = DB::table('v_inventaris_alat as v')
            ->join('alat as a', 'a.id_alat', '=', 'v.id_alat')
            ->join('kategori as k', 'k.id_kategori', '=', 'a.id_kategori')
            ->leftJoinSub($unitCountsSub, 'uc', 'uc.id_alat', '=', 'v.id_alat')
            ->select(
                'v.*',
                'a.id_kategori',
                'a.kode_prefix',
                'a.tingkat_pelabelan',
                'a.keterangan',
                'k.warna_label',
                DB::raw('COALESCE(uc.total_unit_berlabel, 0) AS total_unit_berlabel'),
                DB::raw('COALESCE(uc.unit_terverifikasi, 0) AS unit_terverifikasi')
            );

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('v.kode_alat', 'like', "%{$search}%")
                    ->orWhere('v.barcode', 'like', "%{$search}%")
                    ->orWhere('v.nama_alat', 'like', "%{$search}%")
                    ->orWhere('a.kode_prefix', 'like', "%{$search}%");
            });
        }

        if ($kategoriId !== null && $kategoriId !== '') {
            $query->where('a.id_kategori', (int) $kategoriId);
        }

        if ($kondisi !== null && $kondisi !== '') {
            $query->where('v.kondisi', $kondisi);
        }

        $alatList = $query->orderBy('v.kode_alat')->paginate(10)->withQueryString();
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.alat.index', compact('alatList', 'kategoris', 'search', 'kategoriId', 'kondisi'));
    }

    public function create(): View
    {
        return view('admin.alat.form', [
            'alat' => new Alat(['stok' => 0, 'kondisi' => 'baik', 'tingkat_pelabelan' => 'per_unit']),
            'kategoris' => Kategori::orderBy('nama_kategori')->get(),
            'prefixes' => KodeAsetCounter::orderBy('prefix')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAlat($request);

        $alat = Alat::create($validated);

        LogAktivitas::catat(
            $request->user()->id_user,
            'TAMBAH ALAT',
            "Menambahkan alat {$alat->kode_alat} - {$alat->nama_alat} (stok: {$alat->stok})"
        );

        return redirect()->route('admin.alat.index')
            ->with('success', "Alat \"{$alat->nama_alat}\" berhasil ditambahkan.");
    }

    public function edit(Alat $alat): View
    {
        return view('admin.alat.form', [
            'alat' => $alat,
            'kategoris' => Kategori::orderBy('nama_kategori')->get(),
            'prefixes' => KodeAsetCounter::orderBy('prefix')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Alat $alat): RedirectResponse
    {
        $validated = $this->validateAlat($request, $alat);

        if (empty($validated['barcode'])) {
            $validated['barcode'] = $validated['kode_alat'];
        }

        $alat->update($validated);

        LogAktivitas::catat(
            $request->user()->id_user,
            'UBAH ALAT',
            "Memperbarui alat {$alat->kode_alat} - {$alat->nama_alat} (stok: {$alat->stok}, kondisi: {$alat->kondisi})"
        );

        return redirect()->route('admin.alat.index')
            ->with('success', "Data alat \"{$alat->nama_alat}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Alat $alat): RedirectResponse
    {
        $nama = "{$alat->kode_alat} - {$alat->nama_alat}";

        try {
            $alat->delete();
        } catch (QueryException) {
            return back()->with('error', "Alat \"{$nama}\" tidak dapat dihapus karena sudah tercatat dalam unit fisik atau riwayat peminjaman.");
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'HAPUS ALAT',
            "Menghapus alat {$nama}"
        );

        return redirect()->route('admin.alat.index')
            ->with('success', "Alat \"{$nama}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAlat(Request $request, ?Alat $alat = null): array
    {
        $ignoreId = $alat?->id_alat;

        return $request->validate([
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'kode_alat' => [
                'required',
                'string',
                'max:20',
                Rule::unique('alat', 'kode_alat')->ignore($ignoreId, 'id_alat'),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('alat', 'barcode')->ignore($ignoreId, 'id_alat'),
            ],
            'kode_prefix' => ['nullable', 'string', 'max:10', 'exists:kode_aset_counter,prefix'],
            'tingkat_pelabelan' => ['required', Rule::in(['per_unit', 'per_unit_kecil', 'massal', 'bendera'])],
            'nama_alat' => ['required', 'string', 'max:100'],
            'stok' => ['required', 'integer', 'min:0'],
            'kondisi' => ['required', Rule::in(['baik', 'rusak ringan', 'rusak berat'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
