<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id_user;
        $search = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori');

        $pinjamAktif = (int) (DB::selectOne('SELECT fn_pinjam_aktif(?) AS aktif', [$userId])->aktif ?? 0);

        $query = DB::table('v_inventaris_alat as v')
            ->join('alat as a', 'a.id_alat', '=', 'v.id_alat')
            ->join('kategori as k', 'k.id_kategori', '=', 'a.id_kategori')
            ->select('v.*', 'a.id_kategori', 'a.keterangan', 'k.warna_label');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('v.nama_alat', 'like', "%{$search}%")
                    ->orWhere('v.kode_alat', 'like', "%{$search}%")
                    ->orWhere('v.nama_kategori', 'like', "%{$search}%");
            });
        }

        if ($kategoriId !== null && $kategoriId !== '') {
            $query->where('a.id_kategori', (int) $kategoriId);
        }

        $alatList = $query->orderByDesc('v.stok_tersedia')
            ->orderBy('v.nama_alat')
            ->paginate(12)
            ->withQueryString();

        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('peminjam.katalog.index', compact(
            'alatList',
            'kategoris',
            'pinjamAktif',
            'search',
            'kategoriId'
        ));
    }
}
