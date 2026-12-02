@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('page_title', $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $isEdit ? 'Edit Pengguna: ' . $user->nama_lengkap : 'Tambah Pengguna Baru' }}</h2>
    </div>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline">
        <x-icon name="arrow-left" size="15" />
        <span>Kembali</span>
    </a>
</div>

<div class="card" style="max-width: 700px;">
    <div class="card-body">
        <form method="POST" action="{{ $isEdit ? route('admin.users.update', $user->id_user) : route('admin.users.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap *</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" maxlength="100" required>
                    @error('nama_lengkap') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username *</label>
                    <input type="text" id="username" name="username" class="form-control" value="{{ old('username', $user->username) }}" maxlength="50" required>
                    <div class="form-hint">Hanya huruf, angka, titik, underscore, atau strip.</div>
                    @error('username') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="password">{{ $isEdit ? 'Password Baru (Opsional)' : 'Password *' }}</label>
                    <input type="password" id="password" name="password" class="form-control" {{ $isEdit ? '' : 'required' }} minlength="6">
                    @if ($isEdit)
                        <div class="form-hint">Kosongkan jika tidak ingin mengubah password.</div>
                    @endif
                    @error('password') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_telp">No. Telepon</label>
                    <input type="text" id="no_telp" name="no_telp" class="form-control" value="{{ old('no_telp', $user->no_telp) }}" maxlength="15" placeholder="081234567890">
                    @error('no_telp') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="role">Role *</label>
                    <select id="role" name="role" class="form-control" required>
                        @foreach (['admin' => 'Admin', 'petugas' => 'Petugas', 'peminjam' => 'Peminjam'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('role', $user->role) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Status *</label>
                    <select id="status" name="status" class="form-control" required>
                        @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $user->status) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="actions-inline">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan User' }}</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
