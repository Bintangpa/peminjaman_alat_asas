@extends('layouts.admin')

@section('title', 'Kategori Alat')
@section('page_title', 'Manajemen Kategori Alat')

@section('content')
<div class="page-header">
    <div>
        <h2>Daftar Kategori Alat</h2>
        <p>Kelompok inventaris alat laboratorium / operasional.</p>
    </div>
    <a href="{{ route('admin.kategori.create') }}" class="btn btn-primary">+ Tambah Kategori</a>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.kategori.index') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama atau deskripsi kategori...">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if ($search !== '')
            <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th>Strip Warna Label</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Jenis Alat</th>
                    <th>Total Stok</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kategoris as $kat)
                    <tr>
                        <td class="mono">#{{ $kat->id_kategori }}</td>
                        <td><strong>{{ $kat->nama_kategori }}</strong></td>
                        <td>
                            <span style="display:inline-flex;align-items:center;gap:6px;">
                                <span style="width:18px;height:10px;border-radius:3px;background:{{ $kat->warna_label ?? '#2563eb' }};display:inline-block;"></span>
                                <span class="mono">{{ $kat->warna_label ?? '#2563eb' }}</span>
                            </span>
                        </td>
                        <td class="text-muted">{{ $kat->deskripsi ?: '-' }}</td>
                        <td>{{ $kat->alat_count }} jenis</td>
                        <td>{{ (int) ($kat->alat_sum_stok ?? 0) }} unit</td>
                        <td class="text-right">
                            <div class="actions-inline" style="justify-content: flex-end;">
                                <a href="{{ route('admin.kategori.edit', $kat->id_kategori) }}" class="btn btn-sm btn-outline">Edit</a>
                                <form method="POST" action="{{ route('admin.kategori.destroy', $kat->id_kategori) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori {{ $kat->nama_kategori }}?')">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada kategori ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $kategoris->links('admin.partials.pagination') }}
</div>
@endsection
