<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatUnit;
use App\Models\LogAktivitas;
use App\Models\Opname;
use App\Models\OpnameDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OpnameController extends Controller
{
    public function index(): View
    {
        $opnames = Opname::with('petugas')
            ->withCount([
                'details',
                'details as terpindai_count' => fn ($q) => $q->where('status_scan', 'terpindai'),
                'details as hilang_count' => fn ($q) => $q->where('status_scan', 'hilang'),
                'details as salah_tempat_count' => fn ($q) => $q->where('status_scan', 'salah_tempat'),
            ])
            ->orderByDesc('id_opname')
            ->paginate(10);

        $lokasiList = AlatUnit::whereNotNull('lokasi')
            ->where('lokasi', '!=', '')
            ->distinct()
            ->orderBy('lokasi')
            ->pluck('lokasi');

        return view('admin.opname.index', compact('opnames', 'lokasiList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lokasi' => ['nullable', 'string', 'max:100'],
            'tgl_opname' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $lokasi = trim((string) ($validated['lokasi'] ?? ''));

        $targetUnits = AlatUnit::where('status_unit', '!=', 'afkir')
            ->when($lokasi !== '', fn ($q) => $q->where('lokasi', $lokasi))
            ->get();

        if ($targetUnits->isEmpty()) {
            return back()->with('error', 'Belum ada unit fisik terdaftar untuk lokasi tersebut.');
        }

        $opname = DB::transaction(function () use ($request, $validated, $lokasi, $targetUnits): Opname {
            $kode = 'OPN-' . now()->format('Ymd-His');

            $opname = Opname::create([
                'kode_opname' => $kode,
                'lokasi' => $lokasi !== '' ? $lokasi : null,
                'id_petugas' => $request->user()->id_user,
                'tgl_opname' => $validated['tgl_opname'],
                'status' => 'berjalan',
                'catatan' => ($validated['catatan'] ?? null) ?: null,
            ]);

            foreach ($targetUnits as $unit) {
                OpnameDetail::create([
                    'id_opname' => $opname->id_opname,
                    'id_unit' => $unit->id_unit,
                    'status_scan' => 'hilang',
                ]);
            }

            return $opname;
        });

        LogAktivitas::catat(
            $request->user()->id_user,
            'MULAI OPNAME',
            "Memulai sesi opname {$opname->kode_opname}" . ($opname->lokasi ? " ({$opname->lokasi})" : ' (Semua Lokasi)')
        );

        return redirect()->route('admin.opname.show', $opname->id_opname)
            ->with('success', "Sesi opname {$opname->kode_opname} dimulai dengan {$targetUnits->count()} unit target.");
    }

    public function show(Opname $opname): View
    {
        $opname->load(['petugas', 'details.unit.alat.kategori']);

        $counts = [
            'total' => $opname->details->count(),
            'terpindai' => $opname->details->where('status_scan', 'terpindai')->count(),
            'hilang' => $opname->details->where('status_scan', 'hilang')->count(),
            'salah_tempat' => $opname->details->where('status_scan', 'salah_tempat')->count(),
        ];

        return view('admin.opname.show', compact('opname', 'counts'));
    }

    public function scan(Request $request, Opname $opname): RedirectResponse
    {
        if ($opname->status === 'selesai') {
            return back()->with('error', 'Sesi opname sudah selesai dan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'kode_aset' => ['required', 'string', 'max:25'],
        ]);

        $kode = strtoupper(trim($validated['kode_aset']));
        $unit = AlatUnit::where('kode_aset', $kode)->first();

        if (! $unit) {
            return back()->with('error', "Kode aset \"{$kode}\" tidak terdaftar di sistem.");
        }

        $detail = OpnameDetail::where('id_opname', $opname->id_opname)
            ->where('id_unit', $unit->id_unit)
            ->first();

        $salahTempat = $opname->lokasi && $unit->lokasi !== $opname->lokasi;
        $statusScan = $salahTempat ? 'salah_tempat' : 'terpindai';

        if ($detail) {
            $detail->update([
                'status_scan' => $statusScan,
                'lokasi_ditemukan' => $opname->lokasi ?? $unit->lokasi,
                'waktu_scan' => now(),
            ]);
        } else {
            OpnameDetail::create([
                'id_opname' => $opname->id_opname,
                'id_unit' => $unit->id_unit,
                'status_scan' => 'salah_tempat',
                'lokasi_ditemukan' => $opname->lokasi,
                'waktu_scan' => now(),
                'catatan' => 'Unit terdaftar di lokasi: ' . ($unit->lokasi ?: '-'),
            ]);
        }

        $labelStatus = $statusScan === 'salah_tempat' ? 'Salah Tempat' : 'Terpindai';

        return back()->with('success', "Unit {$unit->kode_aset} ({$unit->alat->nama_alat}) tercatat: {$labelStatus}.");
    }

    public function finish(Request $request, Opname $opname): RedirectResponse
    {
        if ($opname->status === 'selesai') {
            return back()->with('error', 'Sesi opname sudah diselesaikan sebelumnya.');
        }

        $tandaiHilang = $request->boolean('tandai_hilang');

        DB::transaction(function () use ($opname, $tandaiHilang): void {
            if ($tandaiHilang) {
                $missingUnitIds = OpnameDetail::where('id_opname', $opname->id_opname)
                    ->where('status_scan', 'hilang')
                    ->pluck('id_unit');

                if ($missingUnitIds->isNotEmpty()) {
                    AlatUnit::whereIn('id_unit', $missingUnitIds)
                        ->update(['status_unit' => 'hilang']);
                }
            }

            $opname->update(['status' => 'selesai']);
        });

        LogAktivitas::catat(
            $request->user()->id_user,
            'SELESAI OPNAME',
            "Menyelesaikan opname {$opname->kode_opname}"
        );

        return redirect()->route('admin.opname.show', $opname->id_opname)
            ->with('success', "Sesi opname {$opname->kode_opname} telah diselesaikan.");
    }
}
