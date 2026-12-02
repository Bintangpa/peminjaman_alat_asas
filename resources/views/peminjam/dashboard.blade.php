@extends('layouts.admin')

@section('title', 'Dashboard Peminjam')
@section('page_title', 'Dashboard Peminjam (Siswa)')

@section('content')
<div class="page-header">
    <div>
        <h2>Selamat datang, {{ auth()->user()->nama_lengkap }}</h2>
        <p>Pantau kuota peminjaman aktif, jadwal pengembalian, dan ajukan peminjaman alat laboratorium.</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('peminjam.katalog.index') }}" class="btn btn-primary">+ Ajukan Peminjaman</a>
        <a href="{{ route('peminjam.peminjaman.index') }}" class="btn btn-outline">Riwayat Saya</a>
    </div>
</div>

@if ($pinjamAktif >= 3)
    <div class="alert alert-warning">
        <strong>Kuota Penuh (3 / 3):</strong> Anda sudah mencapai batas maksimal 3 peminjaman aktif (status menunggu/disetujui). Kembalikan alat terlebih dahulu untuk mengajukan peminjaman baru.
    </div>
@endif

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Kuota Pinjam Aktif</span>
            <span class="stat-icon {{ $pinjamAktif >= 3 ? 'rose' : 'indigo' }}"><x-icon name="bookmark" /></span>
        </div>
        <div class="stat-value">{{ $pinjamAktif }} / 3</div>
        <div class="stat-sub">Dihitung oleh <span class="mono">fn_pinjam_aktif</span></div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Menunggu Persetujuan</span>
            <span class="stat-icon amber"><x-icon name="clock" /></span>
        </div>
        <div class="stat-value">{{ (int) ($statusCounts['menunggu'] ?? 0) }}</div>
        <div class="stat-sub">Menunggu konfirmasi petugas</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Sedang Dipinjam</span>
            <span class="stat-icon sky"><x-icon name="package" /></span>
        </div>
        <div class="stat-value">{{ (int) ($statusCounts['disetujui'] ?? 0) }}</div>
        <div class="stat-sub">{{ (int) ($statusCounts['dikembalikan'] ?? 0) }} telah dikembalikan</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Denda Tercatat</span>
            <span class="stat-icon {{ $totalDenda > 0 ? 'rose' : 'emerald' }}"><x-icon name="wallet" /></span>
        </div>
        <div class="stat-value">Rp {{ number_format($totalDenda, 0, ',', '.') }}</div>
        <div class="stat-sub">Tarif keterlambatan Rp 2.000/hari/unit</div>
    </div>
</div>

<div class="grid-dashboard">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Peminjaman Aktif Saya</h3>
                <p class="card-subtitle">Status menunggu atau sedang dipinjam</p>
            </div>
            <a href="{{ route('peminjam.peminjaman.index') }}" class="btn btn-sm btn-outline">Semua Riwayat</a>
        </div>

        @if ($peminjamanAktif->isEmpty())
            <div class="empty-state">Anda tidak memiliki peminjaman aktif saat ini.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Alat</th>
                            <th>Qty</th>
                            <th>Jadwal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peminjamanAktif as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->alat->nama_alat }}</strong><br>
                                    <span class="text-muted mono">{{ $item->alat->kode_alat }} · {{ $item->alat->kategori->nama_kategori }}</span>
                                    @if ($item->peminjamanUnits->isNotEmpty())
                                        <div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">
                                            @foreach ($item->peminjamanUnits as $pu)
                                                <span class="badge badge-primary mono" style="font-size:10px;">{{ $pu->unit->kode_aset }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $item->jumlah }}</td>
                                <td>
                                    {{ $item->tgl_pinjam->format('d/m/Y') }}<br>
                                    <span class="text-muted">s/d {{ $item->tgl_kembali_rencana->format('d/m/Y') }}</span>
                                    @if ($item->hari_terlambat > 0)
                                        <br><span class="badge badge-danger" style="margin-top:3px;">Telat {{ $item->hari_terlambat }} hari (Est. Rp {{ number_format($item->estimasi_denda, 0, ',', '.') }})</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $item->status === 'disetujui' ? 'badge-info' : 'badge-warning' }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Alat Siap Dipinjam</h3>
                <p class="card-subtitle">Sumber data: <span class="mono">v_inventaris_alat</span></p>
            </div>
            <a href="{{ route('peminjam.katalog.index') }}" class="btn btn-sm btn-outline">Lihat Katalog</a>
        </div>

        @if ($alatTersedia->isEmpty())
            <div class="empty-state">Belum ada alat yang tersedia saat ini.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Alat</th>
                            <th>Stok</th>
                            <th>Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alatTersedia as $alat)
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <span style="width:4px;height:26px;border-radius:3px;background:{{ $alat->warna_label ?? '#2563eb' }};display:inline-block;"></span>
                                        <div>
                                            <strong>{{ $alat->nama_alat }}</strong><br>
                                            <span class="text-muted">{{ $alat->nama_kategori }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-success">{{ $alat->stok_tersedia }}</span></td>
                                <td><span class="badge {{ $alat->kondisi === 'baik' ? 'badge-success' : 'badge-warning' }}">{{ ucfirst($alat->kondisi) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
