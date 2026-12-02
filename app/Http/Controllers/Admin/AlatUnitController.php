<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\AlatUnit;
use App\Models\KodeAsetCounter;
use App\Models\LogAktivitas;
use App\Services\QrLabelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlatUnitController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $alatId = $request->query('id_alat');
        $kelompok = trim((string) $request->query('kode_kelompok', ''));
        $statusUnit = $request->query('status_unit');
        $verified = $request->query('verified');

        $units = AlatUnit::with(['alat.kategori', 'alat.prefixInfo', 'verifier'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_aset', 'like', "%{$search}%")
                        ->orWhere('nomor_seri', 'like', "%{$search}%")
                        ->orWhere('kode_kelompok', 'like', "%{$search}%")
                        ->orWhere('lokasi', 'like', "%{$search}%")
                        ->orWhereHas('alat', fn ($aq) => $aq
                            ->where('nama_alat', 'like', "%{$search}%")
                            ->orWhere('kode_alat', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%"));
                });
            })
            ->when($alatId !== null && $alatId !== '', fn ($q) => $q->where('id_alat', (int) $alatId))
            ->when($kelompok !== '', fn ($q) => $q->where('kode_kelompok', 'like', "%{$kelompok}%"))
            ->when($statusUnit !== null && $statusUnit !== '', fn ($q) => $q->where('status_unit', $statusUnit))
            ->when($verified !== null && $verified !== '', fn ($q) => $q->where('label_terverifikasi', $verified === '1' ? 1 : 0))
            ->orderByDesc('id_unit')
            ->paginate(12)
            ->withQueryString();

        $summary = AlatUnit::selectRaw('
            COUNT(*) AS total_unit,
            SUM(CASE WHEN label_terverifikasi = 1 THEN 1 ELSE 0 END) AS terverifikasi,
            SUM(CASE WHEN label_terverifikasi = 0 THEN 1 ELSE 0 END) AS belum_verifikasi,
            SUM(CASE WHEN status_unit = "hilang" THEN 1 ELSE 0 END) AS unit_hilang
        ')->first();

        $alatModels = Alat::with('kategori')->orderBy('nama_alat')->get();
        $prefixes = KodeAsetCounter::orderBy('prefix')->get();

        return view('admin.unit.index', compact(
            'units',
            'summary',
            'alatModels',
            'prefixes',
            'search',
            'alatId',
            'kelompok',
            'statusUnit',
            'verified'
        ));
    }

    public function create(Request $request): View
    {
        $selectedAlatId = $request->query('id_alat');

        return view('admin.unit.form', [
            'unit' => new AlatUnit([
                'id_alat' => $selectedAlatId,
                'tahun_perolehan' => (int) now()->format('Y'),
                'kondisi' => 'baik',
                'status_unit' => 'tersedia',
            ]),
            'alatModels' => Alat::with(['kategori', 'prefixInfo'])->orderBy('nama_alat')->get(),
            'prefixes' => KodeAsetCounter::orderBy('prefix')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_alat' => ['required', 'integer', 'exists:alat,id_alat'],
            'prefix' => ['nullable', 'string', 'max:10', 'exists:kode_aset_counter,prefix'],
            'jumlah_unit' => ['required', 'integer', 'min:1', 'max:50'],
            'nomor_seri' => ['nullable', 'string', 'max:100', 'unique:alat_unit,nomor_seri'],
            'kode_kelompok' => ['nullable', 'string', 'max:30'],
            'lokasi' => ['nullable', 'string', 'max:100'],
            'tahun_perolehan' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'kondisi' => ['required', Rule::in(['baik', 'rusak ringan', 'rusak berat'])],
            'status_unit' => ['required', Rule::in(['tersedia', 'dipinjam', 'perawatan', 'hilang', 'afkir'])],
            'foto_awal' => ['nullable', 'image', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $alat = Alat::findOrFail($validated['id_alat']);
        $prefix = ($validated['prefix'] ?? null) ?: $alat->kode_prefix;

        if (! $prefix) {
            return back()
                ->withInput()
                ->withErrors(['prefix' => 'Model alat belum memiliki prefix kode aset. Pilih prefix terlebih dahulu.']);
        }

        if ((int) $validated['jumlah_unit'] > 1 && ! empty($validated['nomor_seri'])) {
            return back()
                ->withInput()
                ->withErrors(['nomor_seri' => 'Nomor seri unik hanya dapat diisi saat mendaftarkan 1 unit sekaligus.']);
        }

        $fotoPath = $this->storeUnitPhoto($request);
        $createdCodes = [];
        $createdIds = [];

        DB::transaction(function () use ($validated, $alat, $prefix, $fotoPath, &$createdCodes, &$createdIds): void {
            if (! $alat->kode_prefix) {
                $alat->update(['kode_prefix' => $prefix]);
            }

            $qty = (int) $validated['jumlah_unit'];
            for ($i = 0; $i < $qty; $i++) {
                $kodeAset = KodeAsetCounter::nextKodeAset($prefix);
                $createdUnit = AlatUnit::create([
                    'id_alat' => $alat->id_alat,
                    'kode_aset' => $kodeAset,
                    'nomor_seri' => $qty === 1 ? (($validated['nomor_seri'] ?? null) ?: null) : null,
                    'kode_kelompok' => ($validated['kode_kelompok'] ?? null) ?: null,
                    'lokasi' => ($validated['lokasi'] ?? null) ?: null,
                    'tahun_perolehan' => ($validated['tahun_perolehan'] ?? null) ?: null,
                    'kondisi' => $validated['kondisi'],
                    'status_unit' => $validated['status_unit'],
                    'foto_awal' => $fotoPath,
                    'catatan' => ($validated['catatan'] ?? null) ?: null,
                ]);
                $createdCodes[] = $kodeAset;
                $createdIds[] = $createdUnit->id_unit;
            }
        });

        LogAktivitas::catat(
            $request->user()->id_user,
            'REGISTRASI UNIT LABEL',
            'Mendaftarkan ' . count($createdCodes) . ' unit ' . $alat->nama_alat . ': ' . implode(', ', $createdCodes)
        );

        return redirect()->route('admin.unit.index')
            ->with('success', count($createdCodes) . ' unit berhasil didaftarkan (' . implode(', ', $createdCodes) . ').')
            ->with('new_unit_ids', $createdIds);
    }

    public function show(AlatUnit $unit, QrLabelService $qrService): View
    {
        $unit->load(['alat.kategori', 'alat.prefixInfo', 'verifier']);
        $qrDataUri = $qrService->makeSvgDataUri($unit->kode_aset);

        return view('admin.unit.show', compact('unit', 'qrDataUri'));
    }

    public function edit(AlatUnit $unit): View
    {
        $unit->load(['alat.kategori', 'alat.prefixInfo']);

        return view('admin.unit.form', [
            'unit' => $unit,
            'alatModels' => Alat::with(['kategori', 'prefixInfo'])->orderBy('nama_alat')->get(),
            'prefixes' => KodeAsetCounter::orderBy('prefix')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, AlatUnit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_seri' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('alat_unit', 'nomor_seri')->ignore($unit->id_unit, 'id_unit'),
            ],
            'kode_kelompok' => ['nullable', 'string', 'max:30'],
            'lokasi' => ['nullable', 'string', 'max:100'],
            'tahun_perolehan' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'kondisi' => ['required', Rule::in(['baik', 'rusak ringan', 'rusak berat'])],
            'status_unit' => ['required', Rule::in(['tersedia', 'dipinjam', 'perawatan', 'hilang', 'afkir'])],
            'foto_awal' => ['nullable', 'image', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('foto_awal')) {
            $validated['foto_awal'] = $this->storeUnitPhoto($request);
        } else {
            unset($validated['foto_awal']);
        }

        $unit->update([
            'nomor_seri' => ($validated['nomor_seri'] ?? null) ?: null,
            'kode_kelompok' => ($validated['kode_kelompok'] ?? null) ?: null,
            'lokasi' => ($validated['lokasi'] ?? null) ?: null,
            'tahun_perolehan' => ($validated['tahun_perolehan'] ?? null) ?: null,
            'kondisi' => $validated['kondisi'],
            'status_unit' => $validated['status_unit'],
            'foto_awal' => $validated['foto_awal'] ?? $unit->foto_awal,
            'catatan' => ($validated['catatan'] ?? null) ?: null,
        ]);

        LogAktivitas::catat(
            $request->user()->id_user,
            'UBAH UNIT LABEL',
            "Memperbarui unit {$unit->kode_aset} (lokasi: {$unit->lokasi}, kondisi: {$unit->kondisi}, status: {$unit->status_unit})"
        );

        return redirect()->route('admin.unit.show', $unit->id_unit)
            ->with('success', "Data unit {$unit->kode_aset} berhasil diperbarui.");
    }

    public function verifyScan(Request $request, ?AlatUnit $unit = null): RedirectResponse
    {
        if (! $unit) {
            $data = $request->validate([
                'kode_aset' => ['required', 'string', 'max:25'],
            ]);

            $kode = strtoupper(trim($data['kode_aset']));
            $unit = AlatUnit::where('kode_aset', $kode)->first();

            if (! $unit) {
                return back()->with('error', "Unit dengan kode aset \"{$kode}\" tidak ditemukan.");
            }
        }

        $unit->update([
            'label_terverifikasi' => true,
            'verified_at' => now(),
            'verified_by' => $request->user()->id_user,
        ]);

        LogAktivitas::catat(
            $request->user()->id_user,
            'VERIFIKASI LABEL UNIT',
            "Label QR unit {$unit->kode_aset} terverifikasi terbaca"
        );

        return back()->with('success', "Label unit {$unit->kode_aset} berhasil diverifikasi terbaca.");
    }

    public function printLabels(Request $request, QrLabelService $qrService): View
    {
        return view('admin.unit.print', [
            'labels' => $this->collectLabels($request, $qrService),
            'ukuranOverride' => $request->query('ukuran'),
        ]);
    }

    public function pdfLabels(Request $request, QrLabelService $qrService): Response
    {
        $labels = $this->collectLabels($request, $qrService);
        $pdf = $qrService->renderStickerPdf($labels);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="stiker-label-qr.pdf"',
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function collectLabels(Request $request, QrLabelService $qrService): Collection
    {
        $ids = array_filter(array_map('intval', (array) $request->query('ids', [])));
        $alatId = $request->query('id_alat');
        $kelompok = trim((string) $request->query('kode_kelompok', ''));
        $lokasi = trim((string) $request->query('lokasi', ''));
        $ukuranOverride = $request->query('ukuran');

        return AlatUnit::with(['alat.kategori', 'alat.prefixInfo'])
            ->when($ids !== [], fn ($q) => $q->whereIn('id_unit', $ids))
            ->when($ids === [] && $alatId, fn ($q) => $q->where('id_alat', (int) $alatId))
            ->when($ids === [] && $kelompok !== '', fn ($q) => $q->where('kode_kelompok', $kelompok))
            ->when($ids === [] && $lokasi !== '', fn ($q) => $q->where('lokasi', $lokasi))
            ->orderBy('kode_aset')
            ->get()
            ->map(function (AlatUnit $unit) use ($qrService, $ukuranOverride) {
                $defaultSize = $unit->alat->prefixInfo?->ukuran_label ?? match ($unit->alat->tingkat_pelabelan) {
                    'per_unit_kecil' => '30x15',
                    'bendera' => '20x50',
                    default => '50x25',
                };

                return [
                    'unit' => $unit,
                    'qr' => $qrService->makeSvgDataUri($unit->kode_aset),
                    'ukuran' => in_array($ukuranOverride, ['50x25', '30x15', '20x50'], true)
                        ? $ukuranOverride
                        : $defaultSize,
                    'warna' => $unit->alat->kategori->warna_label ?? '#2563eb',
                ];
            });
    }

    public function destroy(Request $request, AlatUnit $unit): RedirectResponse
    {
        $kode = $unit->kode_aset;
        $foto = $unit->foto_awal;
        $sharedPhotoCount = $foto ? AlatUnit::where('foto_awal', $foto)->count() : 0;

        $unit->delete();

        if ($foto && $sharedPhotoCount <= 1) {
            $fullPath = public_path($foto);
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'HAPUS UNIT LABEL',
            "Menghapus unit {$kode} (nomor urut counter tetap dipertahankan agar tidak dipakai ulang)"
        );

        return redirect()->route('admin.unit.index')
            ->with('success', "Unit {$kode} dihapus. Nomor urut tidak akan dipakai ulang.");
    }

    public function syncStock(Request $request): RedirectResponse
    {
        $models = Alat::withCount([
            'units',
            'units as unit_tersedia_count' => fn ($q) => $q->where('status_unit', 'tersedia'),
        ])->where('tingkat_pelabelan', '!=', 'massal')->get();

        $updated = 0;
        foreach ($models as $model) {
            if ($model->units_count > 0 && $model->stok !== $model->unit_tersedia_count) {
                $model->update(['stok' => $model->unit_tersedia_count]);
                $updated++;
            }
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'SINKRON STOK UNIT',
            "Menyinkronkan stok {$updated} model alat berdasarkan jumlah unit berstatus tersedia"
        );

        return back()->with('success', "Sinkronisasi selesai: {$updated} model alat diperbarui mengikuti jumlah unit berstatus tersedia.");
    }

    private function storeUnitPhoto(Request $request): ?string
    {
        if (! $request->hasFile('foto_awal')) {
            return null;
        }

        $dir = public_path('uploads/units');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $request->file('foto_awal');
        $filename = now()->format('YmdHis') . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);

        return 'uploads/units/' . $filename;
    }
}
