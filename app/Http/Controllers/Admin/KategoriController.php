<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $kategoris = Kategori::withCount('alat')
            ->withSum('alat', 'stok')
            ->when($search !== '', fn ($q) => $q->where('nama_kategori', 'like', "%{$search}%")
                ->orWhere('deskripsi', 'like', "%{$search}%"))
            ->orderBy('nama_kategori')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kategori.index', compact('kategoris', 'search'));
    }

    public function create(): View
    {
        return view('admin.kategori.form', [
            'kategori' => new Kategori(['warna_label' => '#2563eb']),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateKategori($request);

        $kategori = Kategori::create($validated);

        LogAktivitas::catat(
            $request->user()->id_user,
            'TAMBAH KATEGORI',
            "Menambahkan kategori {$kategori->nama_kategori}"
        );

        return redirect()->route('admin.kategori.index')
            ->with('success', "Kategori \"{$kategori->nama_kategori}\" berhasil ditambahkan.");
    }

    public function edit(Kategori $kategori): View
    {
        return view('admin.kategori.form', [
            'kategori' => $kategori,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $validated = $this->validateKategori($request, $kategori);

        $kategori->update($validated);

        LogAktivitas::catat(
            $request->user()->id_user,
            'UBAH KATEGORI',
            "Memperbarui kategori {$kategori->nama_kategori}"
        );

        return redirect()->route('admin.kategori.index')
            ->with('success', "Kategori \"{$kategori->nama_kategori}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Kategori $kategori): RedirectResponse
    {
        $nama = $kategori->nama_kategori;

        try {
            $kategori->delete();
        } catch (QueryException) {
            return back()->with('error', "Kategori \"{$nama}\" tidak dapat dihapus karena masih memiliki data alat.");
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'HAPUS KATEGORI',
            "Menghapus kategori {$nama}"
        );

        return redirect()->route('admin.kategori.index')
            ->with('success', "Kategori \"{$nama}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateKategori(Request $request, ?Kategori $kategori = null): array
    {
        $ignoreId = $kategori?->id_kategori;

        return $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kategori', 'nama_kategori')->ignore($ignoreId, 'id_kategori'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'warna_label' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
    }
}
