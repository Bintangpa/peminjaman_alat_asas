@extends('layouts.admin')

@section('title', 'Manajemen Alat (Model)')
@section('page_title', 'Manajemen Data Alat (Model)')

@section('content')
<div class="page-header">
    <div>
        <h2>Daftar Model / Jenis Alat</h2>
        <p>Barcode pada level ini adalah barcode pabrik (EAN/UPC). Identitas fisik tiap unit dikelola di menu <a href="{{ route('admin.unit.index') }}" style="text-decoration:underline;">Unit &amp; Label QR</a>.</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('admin.unit.index') }}" class="btn btn-outline">Kelola Unit &amp; Label QR</a>
        <a href="{{ route('admin.alat.create') }}" class="btn btn-primary">+ Tambah Model Alat</a>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.alat.index') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari kode, barcode pabrik, prefix, nama...">
        <select name="kategori" class="form-control">
            <option value="">Semua Kategori</option>
            @foreach ($kategoris as $kat)
                <option value="{{ $kat->id_kategori }}" @selected((string) $kategoriId === (string) $kat->id_kategori)>
                    {{ $kat->nama_kategori }}
                </option>
            @endforeach
        </select>
        <select name="kondisi" class="form-control">
            <option value="">Semua Kondisi</option>
            @foreach (['baik' => 'Baik', 'rusak ringan' => 'Rusak Ringan', 'rusak berat' => 'Rusak Berat'] as $val => $label)
                <option value="{{ $val }}" @selected($kondisi === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        @if ($search !== '' || $kategoriId || $kondisi)
            <a href="{{ route('admin.alat.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode / Barcode Pabrik</th>
                    <th>Nama Model Alat</th>
                    <th>Prefix &amp; Pelabelan</th>
                    <th>Stok (V)</th>
                    <th>Unit Berlabel</th>
                    <th>Kondisi</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alatList as $item)
                    @php
                        $pelabelanText = match($item->tingkat_pelabelan) {
                            'per_unit' => '1 Label / Unit (50×25)',
                            'per_unit_kecil' => 'Label Kecil (30×15)',
                            'bendera' => 'Label Bendera (20×50)',
                            default => 'Per Boks / Massal',
                        };
                    @endphp
                    <tr>
                        <td>
                            <strong class="mono">{{ $item->kode_alat }}</strong><br>
                            <span class="text-muted mono" title="Barcode Pabrik/Model">{{ $item->barcode ?? '-' }}</span>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span style="width:4px;height:28px;border-radius:3px;background:{{ $item->warna_label ?? '#2563eb' }};display:inline-block;flex-shrink:0;"></span>
                                <div>
                                    <strong>{{ $item->nama_alat }}</strong><br>
                                    <span class="text-muted">{{ $item->nama_kategori }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($item->kode_prefix)
                                <span class="badge badge-primary mono">{{ $item->kode_prefix }}</span>
                            @else
                                <span class="badge badge-neutral">Belum diset</span>
                            @endif
                            <br><span class="text-muted" style="font-size:11px;">{{ $pelabelanText }}</span>
                        </td>
                        <td>
                            <strong>{{ $item->stok_tersedia }}</strong> tersedia<br>
                            <span class="text-muted" style="font-size:11px;">{{ $item->sedang_dipinjam }} dipinjam · {{ $item->total_aset }} total</span>
                        </td>
                        <td>
                            <a href="{{ route('admin.unit.index', ['id_alat' => $item->id_alat]) }}" class="badge badge-info">
                                {{ (int) $item->total_unit_berlabel }} unit
                            </a>
                            <br><span class="text-muted" style="font-size:11px;">{{ (int) $item->unit_terverifikasi }} terverifikasi</span>
                        </td>
                        <td>
                            @php
                                $badge = match($item->kondisi) {
                                    'baik' => 'badge-success',
                                    'rusak ringan' => 'badge-warning',
                                    default => 'badge-danger',
                                };
                            @endphp
                            <span class="badge {{ $badge }}">{{ ucfirst($item->kondisi) }}</span>
                        </td>
                        <td class="text-right">
                            <div class="actions-inline" style="justify-content: flex-end;">
                                <a href="{{ route('admin.unit.create', ['id_alat' => $item->id_alat]) }}" class="btn btn-sm btn-primary">+ Unit</a>
                                <a href="{{ route('admin.alat.edit', $item->id_alat) }}" class="btn btn-sm btn-outline">Edit</a>
                                <form method="POST" action="{{ route('admin.alat.destroy', $item->id_alat) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus alat {{ $item->nama_alat }}?')">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada data alat yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $alatList->links('admin.partials.pagination') }}
</div>
@endsection
