@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Kategori' : 'Tambah Kategori')
@section('page_title', $isEdit ? 'Edit Kategori Alat' : 'Tambah Kategori Alat')

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $isEdit ? 'Edit Kategori: ' . $kategori->nama_kategori : 'Tambah Kategori Baru' }}</h2>
    </div>
    <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline">
        <x-icon name="arrow-left" size="15" />
        <span>Kembali</span>
    </a>
</div>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <form method="POST" action="{{ $isEdit ? route('admin.kategori.update', $kategori->id_kategori) : route('admin.kategori.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="form-group">
                <label class="form-label" for="nama_kategori">Nama Kategori *</label>
                <input type="text" id="nama_kategori" name="nama_kategori" class="form-control" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" maxlength="50" required>
                @error('nama_kategori') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="deskripsi">Deskripsi</label>
                <input type="text" id="deskripsi" name="deskripsi" class="form-control" value="{{ old('deskripsi', $kategori->deskripsi) }}" maxlength="255" placeholder="Deskripsi singkat kategori">
                @error('deskripsi') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="warna_label">Warna Strip Label Kategori *</label>
                <div style="display:flex;align-items:center;gap:10px;">
                    <input type="color" id="warna_label" name="warna_label" value="{{ old('warna_label', $kategori->warna_label ?: '#2563eb') }}" style="width:48px;height:38px;border:1px solid var(--border-strong);border-radius:8px;padding:2px;background:#fff;cursor:pointer;">
                    <span class="form-hint" style="margin:0;">Digunakan sebagai strip warna di bagian bawah stiker QR kategori ini.</span>
                </div>
                @error('warna_label') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="actions-inline">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kategori' }}</button>
                <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
