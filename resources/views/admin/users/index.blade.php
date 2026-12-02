@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="page-header">
    <div>
        <h2>Daftar Pengguna Sistem</h2>
        <p>Kelola akun Administrator, Petugas, dan Peminjam beserta status aktifnya.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">+ Tambah User</a>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, username, no. telp...">
        <select name="role" class="form-control">
            <option value="">Semua Role</option>
            @foreach (['admin' => 'Admin', 'petugas' => 'Petugas', 'peminjam' => 'Peminjam'] as $val => $label)
                <option value="{{ $val }}" @selected($role === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" class="form-control">
            <option value="">Semua Status</option>
            @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $val => $label)
                <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        @if ($search !== '' || $role || $status)
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>No. Telp</th>
                    <th>Status</th>
                    <th>Riwayat Pinjam</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td class="mono">#{{ $u->id_user }}</td>
                        <td>
                            <strong>{{ $u->nama_lengkap }}</strong>
                            @if ($u->id_user === auth()->user()->id_user)
                                <span class="badge badge-primary" style="margin-left: 4px;">Anda</span>
                            @endif
                        </td>
                        <td class="mono">{{ $u->username }}</td>
                        <td>
                            @php
                                $roleBadge = match($u->role) {
                                    'admin' => 'badge-primary',
                                    'petugas' => 'badge-info',
                                    default => 'badge-neutral',
                                };
                            @endphp
                            <span class="badge {{ $roleBadge }}">{{ ucfirst($u->role) }}</span>
                        </td>
                        <td>{{ $u->no_telp ?: '-' }}</td>
                        <td>
                            <span class="badge {{ $u->status === 'aktif' ? 'badge-success' : 'badge-danger' }}">
                                {{ ucfirst($u->status) }}
                            </span>
                        </td>
                        <td>{{ $u->peminjaman_count }} transaksi</td>
                        <td class="text-right">
                            <div class="actions-inline" style="justify-content: flex-end;">
                                <a href="{{ route('admin.users.edit', $u->id_user) }}" class="btn btn-sm btn-outline">Edit</a>

                                @if ($u->id_user !== auth()->user()->id_user)
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $u->id_user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline">
                                            {{ $u->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.destroy', $u->id_user) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus pengguna {{ $u->nama_lengkap }}?')">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-state">Tidak ada pengguna ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links('admin.partials.pagination') }}
</div>
@endsection
