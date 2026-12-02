@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Model Alat' : 'Tambah Model Alat')
@section('page_title', $isEdit ? 'Edit Data Alat' : 'Tambah Data Alat')

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $isEdit ? 'Perbarui Alat: ' . $alat->nama_alat : 'Tambah Model Alat Baru' }}</h2>
        <p>Barcode pabrik/model (EAN/UPC) berlaku untuk seluruh unit dengan model yang sama; kode aset unik per unit dibuat otomatis di menu Unit.</p>
    </div>
    <a href="{{ route('admin.alat.index') }}" class="btn btn-outline">
        <x-icon name="arrow-left" size="15" />
        <span>Kembali</span>
    </a>
</div>

<div class="card" style="max-width: 780px;">
    <div class="card-body">
        <form method="POST" action="{{ $isEdit ? route('admin.alat.update', $alat->id_alat) : route('admin.alat.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="kode_alat">Kode Model Alat *</label>
                    <input type="text" id="kode_alat" name="kode_alat" class="form-control" value="{{ old('kode_alat', $alat->kode_alat) }}" maxlength="20" required placeholder="ALT-010">
                    @error('kode_alat') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="barcode">Barcode Pabrik / Model (EAN/UPC)</label>
                    <input type="text" id="barcode" name="barcode" class="form-control" value="{{ old('barcode', $alat->barcode) }}" maxlength="30" placeholder="Contoh: 8806095012345 (kosong = kode alat)">
                    @error('barcode') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="nama_alat">Nama Model Alat *</label>
                    <input type="text" id="nama_alat" name="nama_alat" class="form-control" value="{{ old('nama_alat', $alat->nama_alat) }}" maxlength="100" required>
                    @error('nama_alat') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="id_kategori">Kategori *</label>
                    <select id="id_kategori" name="id_kategori" class="form-control" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($kategoris as $kat)
                            <option value="{{ $kat->id_kategori }}" @selected((string) old('id_kategori', $alat->id_kategori) === (string) $kat->id_kategori)>
                                {{ $kat->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_kategori') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="kode_prefix">Prefix Kode Aset Unit</label>
                    <select id="kode_prefix" name="kode_prefix" class="form-control">
                        <option value="">-- Pilih Prefix (Opsional) --</option>
                        @foreach ($prefixes as $pref)
                            <option value="{{ $pref->prefix }}" @selected(old('kode_prefix', $alat->kode_prefix) === $pref->prefix)>
                                {{ $pref->prefix }} — {{ $pref->nama_jenis }} ({{ $pref->ukuran_label }} mm)
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Digunakan untuk generate kode aset unik seperti <span class="mono">PC-0001</span>.</div>
                    @error('kode_prefix') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="tingkat_pelabelan">Tingkat Pelabelan *</label>
                    <select id="tingkat_pelabelan" name="tingkat_pelabelan" class="form-control" required>
                        @foreach ([
                            'per_unit' => 'Aset Bernilai/Berseri (1 label/unit, 50×25 mm)',
                            'per_unit_kecil' => 'Perangkat Kecil (1 label/unit kecil, 30×15 mm)',
                            'bendera' => 'Kabel / Adaptor (Label bendera 20×50 mm)',
                            'massal' => 'Barang Habis Pakai / Massal (Label per boks)',
                        ] as $val => $label)
                            <option value="{{ $val }}" @selected(old('tingkat_pelabelan', $alat->tingkat_pelabelan ?: 'per_unit') === $val)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('tingkat_pelabelan') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="stok">Stok Tersedia *</label>
                    <input type="number" id="stok" name="stok" class="form-control" value="{{ old('stok', $alat->stok) }}" min="0" required>
                    @error('stok') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="kondisi">Kondisi *</label>
                    <select id="kondisi" name="kondisi" class="form-control" required>
                        @foreach (['baik' => 'Baik', 'rusak ringan' => 'Rusak Ringan', 'rusak berat' => 'Rusak Berat'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('kondisi', $alat->kondisi) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kondisi') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="keterangan">Keterangan</label>
                <input type="text" id="keterangan" name="keterangan" class="form-control" value="{{ old('keterangan', $alat->keterangan) }}" maxlength="255" placeholder="Catatan umum model alat">
                @error('keterangan') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="actions-inline">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Model Alat' }}</button>
                <a href="{{ route('admin.alat.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
