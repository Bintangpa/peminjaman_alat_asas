@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Unit ' . $unit->kode_aset : 'Daftarkan Unit Baru')
@section('page_title', $isEdit ? 'Edit Unit Fisik' : 'Registrasi Unit & Generate Kode Aset')

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $isEdit ? 'Edit Unit: ' . $unit->kode_aset : 'Daftarkan Unit Fisik Baru' }}</h2>
        <p>{{ $isEdit ? 'Kode aset fisik bersifat permanen dan tidak diubah meskipun alat berpindah lab.' : 'Sistem otomatis membuat kode aset urut berikutnya (mis. PC-0001) berdasarkan prefix jenis alat.' }}</p>
    </div>
    <a href="{{ $isEdit ? route('admin.unit.show', $unit->id_unit) : route('admin.unit.index') }}" class="btn btn-outline">
        <x-icon name="arrow-left" size="15" />
        <span>Kembali</span>
    </a>
</div>

<div class="card" style="max-width: 820px;">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.unit.update', $unit->id_unit) : route('admin.unit.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            @if (! $isEdit)
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="id_alat">Model / Jenis Alat *</label>
                        <select id="id_alat" name="id_alat" class="form-control" required onchange="syncPrefixFromAlat(this)">
                            <option value="">-- Pilih Model Alat --</option>
                            @foreach ($alatModels as $m)
                                <option value="{{ $m->id_alat }}" data-prefix="{{ $m->kode_prefix }}" data-barcode="{{ $m->barcode ?? '-' }}" @selected((string) old('id_alat', $unit->id_alat) === (string) $m->id_alat)>
                                    {{ $m->kode_alat }} — {{ $m->nama_alat }} ({{ $m->kategori->nama_kategori }})
                                </option>
                            @endforeach
                        </select>
                        <div id="barcodePabrikInfo" class="form-hint"></div>
                        @error('id_alat') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prefix">Prefix Kode Aset *</label>
                        <select id="prefix" name="prefix" class="form-control">
                            <option value="">-- Gunakan Prefix Default Model --</option>
                            @foreach ($prefixes as $pref)
                                <option value="{{ $pref->prefix }}" data-last="{{ $pref->last_number }}" @selected(old('prefix') === $pref->prefix)>
                                    {{ $pref->prefix }} — {{ $pref->nama_jenis }} (next: {{ sprintf('%s-%04d', $pref->prefix, $pref->last_number + 1) }})
                                </option>
                            @endforeach
                        </select>
                        <div id="kodeGeneratePreview" class="form-hint"></div>
                        @error('prefix') <div class="form-error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="jumlah_unit">Jumlah Unit Didaftarkan *</label>
                        <input type="number" id="jumlah_unit" name="jumlah_unit" class="form-control" value="{{ old('jumlah_unit', 1) }}" min="1" max="50" required>
                        <div class="form-hint">Isi &gt; 1 untuk batch unit sejenis; nomor seri hanya bisa diisi jika jumlah = 1.</div>
                        @error('jumlah_unit') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="nomor_seri">Nomor Seri Pabrik (Opsional)</label>
                        <input type="text" id="nomor_seri" name="nomor_seri" class="form-control" value="{{ old('nomor_seri', $unit->nomor_seri) }}" maxlength="100" placeholder="Contoh: SN-4F29K1">
                        @error('nomor_seri') <div class="form-error">{{ $message }}</div> @enderror
                    </div>
                </div>
            @else
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kode Aset (Tetap)</label>
                        <input type="text" class="form-control mono" value="{{ $unit->kode_aset }}" disabled>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="nomor_seri">Nomor Seri Pabrik</label>
                        <input type="text" id="nomor_seri" name="nomor_seri" class="form-control" value="{{ old('nomor_seri', $unit->nomor_seri) }}" maxlength="100">
                        @error('nomor_seri') <div class="form-error">{{ $message }}</div> @enderror
                    </div>
                </div>
            @endif

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="lokasi">Lokasi Saat Ini</label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" value="{{ old('lokasi', $unit->lokasi) }}" maxlength="100" placeholder="Contoh: Lab RPL 1">
                    @error('lokasi') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="kode_kelompok">Kode Kelompok / Meja</label>
                    <input type="text" id="kode_kelompok" name="kode_kelompok" class="form-control" value="{{ old('kode_kelompok', $unit->kode_kelompok) }}" maxlength="30" placeholder="Contoh: RPL1-M07">
                    <div class="form-hint">Mengelompokkan PC, monitor, keyboard, mouse di meja yang sama.</div>
                    @error('kode_kelompok') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="tahun_perolehan">Tahun Perolehan</label>
                    <input type="number" id="tahun_perolehan" name="tahun_perolehan" class="form-control" value="{{ old('tahun_perolehan', $unit->tahun_perolehan) }}" min="1990" max="2100">
                    @error('tahun_perolehan') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="kondisi">Kondisi *</label>
                    <select id="kondisi" name="kondisi" class="form-control" required>
                        @foreach (['baik' => 'Baik', 'rusak ringan' => 'Rusak Ringan', 'rusak berat' => 'Rusak Berat'] as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('kondisi', $unit->kondisi) === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    @error('kondisi') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="status_unit">Status Unit *</label>
                    <select id="status_unit" name="status_unit" class="form-control" required>
                        @foreach (['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'perawatan' => 'Perawatan', 'hilang' => 'Hilang', 'afkir' => 'Afkir'] as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('status_unit', $unit->status_unit) === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    @error('status_unit') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="foto_awal">Foto Kondisi Awal (Maks. 2MB)</label>
                    <input type="file" id="foto_awal" name="foto_awal" class="form-control" accept="image/*">
                    @error('foto_awal') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="catatan">Catatan</label>
                <input type="text" id="catatan" name="catatan" class="form-control" value="{{ old('catatan', $unit->catatan) }}" maxlength="255">
                @error('catatan') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="actions-inline">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Daftarkan & Generate Kode Aset' }}</button>
                <a href="{{ route('admin.unit.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function syncPrefixFromAlat(select) {
        const option = select.options[select.selectedIndex];
        const prefix = option ? option.getAttribute('data-prefix') : '';
        const barcode = option ? option.getAttribute('data-barcode') : '';
        const prefixSelect = document.getElementById('prefix');
        const barcodeInfo = document.getElementById('barcodePabrikInfo');

        if (barcodeInfo) {
            barcodeInfo.innerHTML = option && option.value
                ? 'Barcode pabrik (sama untuk semua unit model ini): <span class="mono">' + barcode + '</span>'
                : '';
        }

        if (prefix && prefixSelect) {
            prefixSelect.value = prefix;
        }
        updateCodePreview();
    }

    function updateCodePreview() {
        const prefixSelect = document.getElementById('prefix');
        const qtyInput = document.getElementById('jumlah_unit');
        const previewEl = document.getElementById('kodeGeneratePreview');
        if (!prefixSelect || !qtyInput || !previewEl) return;

        const opt = prefixSelect.options[prefixSelect.selectedIndex];
        const pref = opt ? opt.value : '';
        const last = opt ? parseInt(opt.getAttribute('data-last') || '0', 10) : 0;
        const qty = Math.max(1, Math.min(50, parseInt(qtyInput.value || '1', 10)));

        if (!pref) {
            previewEl.textContent = '';
            return;
        }
        const pad = (n) => String(n).padStart(4, '0');
        const first = pref + '-' + pad(last + 1);
        const end = pref + '-' + pad(last + qty);
        previewEl.innerHTML = qty === 1
            ? 'Akan membuat 1 kode aset unik: <strong class="mono">' + first + '</strong>'
            : 'Akan membuat <strong>' + qty + ' kode aset berbeda</strong>: <strong class="mono">' + first + '</strong> s/d <strong class="mono">' + end + '</strong>';
    }

    document.addEventListener('DOMContentLoaded', () => {
        const alatSelect = document.getElementById('id_alat');
        const prefixSelect = document.getElementById('prefix');
        const qtyInput = document.getElementById('jumlah_unit');

        if (alatSelect) {
            syncPrefixFromAlat(alatSelect);
        }
        if (prefixSelect) prefixSelect.addEventListener('change', updateCodePreview);
        if (qtyInput) qtyInput.addEventListener('input', updateCodePreview);
    });
</script>
@endpush
