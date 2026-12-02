<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogAktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $aktivitasFilter = $request->query('aktivitas');

        $logs = LogAktivitas::with('user')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('aktivitas', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($uq) => $uq
                            ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%"));
                });
            })
            ->when($aktivitasFilter !== null && $aktivitasFilter !== '', fn ($q) => $q->where('aktivitas', $aktivitasFilter))
            ->orderByDesc('waktu')
            ->orderByDesc('id_log')
            ->paginate(15)
            ->withQueryString();

        $daftarAktivitas = LogAktivitas::select('aktivitas')
            ->distinct()
            ->orderBy('aktivitas')
            ->pluck('aktivitas');

        return view('admin.logs.index', compact('logs', 'daftarAktivitas', 'search', 'aktivitasFilter'));
    }
}
