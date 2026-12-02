@extends('layouts.admin')

@section('title', 'Dashboard Petugas')
@section('page_title', 'Dashboard Petugas')

@section('content')
<div class="page-header">
    <div>
        <h2>Selamat datang, {{ auth()->user()->nama_lengkap }}</h2>
        <p>Kelola persetujuan peminjaman, pengembalian, unit berlabel QR, dan stock opname dari sini.</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('admin.peminjaman.index', ['status' => 'menunggu']) }}" class="btn btn-primary">Proses Peminjaman</a>
        <a href="{{ route('admin.opname.index') }}" class="btn btn-outline">Stock Opname</a>
    </div>
</div>

@if ($peminjamanTerlambat->isNotEmpty())
    <div class="alert alert-warning">
        <strong>Perhatian:</strong> Terdapat <strong>{{ $peminjamanTerlambat->count() }}</strong> peminjaman aktif yang melewati tanggal kembali rencana.
        <a href="{{ route('admin.peminjaman.index', ['status' => 'disetujui']) }}" style="text-decoration: underline; margin-left: 6px; display:inline-flex; align-items:center; gap:4px;">Lihat detail <x-icon name="arrow-right" size="14" /></a>
    </div>
@endif

@if ((int) ($statusCounts['menunggu'] ?? 0) > 0)
    <div class="alert alert-info">
        Ada <strong>{{ (int) $statusCounts['menunggu'] }}</strong> pengajuan peminjaman menunggu persetujuan.
        <a href="{{ route('admin.peminjaman.index', ['status' => 'menunggu']) }}" style="text-decoration: underline; margin-left: 6px; display:inline-flex; align-items:center; gap:4px;">Tinjau sekarang <x-icon name="arrow-right" size="14" /></a>
    </div>
@endif

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Menunggu Persetujuan</span>
            <span class="stat-icon amber"><x-icon name="clock" /></span>
        </div>
        <div class="stat-value">{{ (int) ($statusCounts['menunggu'] ?? 0) }}</div>
        <div class="stat-sub">Pengajuan yang perlu diproses</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Sedang Dipinjam</span>
            <span class="stat-icon indigo"><x-icon name="package" /></span>
        </div>
        <div class="stat-value">{{ (int) ($statusCounts['disetujui'] ?? 0) }}</div>
        <div class="stat-sub">{{ $peminjamanHariIni }} jadwal pinjam hari ini</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Terlambat</span>
            <span class="stat-icon rose"><x-icon name="alert-triangle" /></span>
        </div>
        <div class="stat-value">{{ $peminjamanTerlambat->count() }}</div>
        <div class="stat-sub">Perlu diproses pengembaliannya</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Unit Belum Verifikasi</span>
            <span class="stat-icon sky"><x-icon name="qr-code" /></span>
        </div>
        <div class="stat-value">{{ (int) ($unitSummary->belum_verifikasi ?? 0) }}</div>
        <div class="stat-sub">{{ (int) ($unitSummary->terverifikasi ?? 0) }} dari {{ (int) ($unitSummary->total_unit ?? 0) }} unit terverifikasi</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Unit Hilang</span>
            <span class="stat-icon rose"><x-icon name="search" /></span>
        </div>
        <div class="stat-value">{{ (int) ($unitSummary->unit_hilang ?? 0) }}</div>
        <div class="stat-sub">Berdasarkan status unit fisik</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Opname Berjalan</span>
            <span class="stat-icon emerald"><x-icon name="clipboard-list" /></span>
        </div>
        <div class="stat-value">{{ $opnameBerjalan->count() }}</div>
        <div class="stat-sub">Sesi opname yang belum diselesaikan</div>
    </div>
</div>

<div class="grid-dashboard">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Pengajuan Menunggu Persetujuan</h3>
                <p class="card-subtitle">Setujui atau tolak pengajuan peminjaman</p>
            </div>
            <a href="{{ route('admin.peminjaman.index', ['status' => 'menunggu']) }}" class="btn btn-sm btn-outline">Semua Transaksi</a>
        </div>

        @if ($peminjamanMenunggu->isEmpty())
            <div class="empty-state">Tidak ada pengajuan peminjaman yang menunggu persetujuan.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Peminjam</th>
                            <th>Alat</th>
                            <th>Qty</th>
                            <th>Jadwal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peminjamanMenunggu as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->peminjam->nama_lengkap }}</strong><br>
                                    <span class="text-muted mono">{{ '@' . $item->peminjam->username }}</span>
                                </td>
                                <td>
                                    <strong>{{ $item->alat->nama_alat }}</strong><br>
                                    <span class="text-muted">{{ $item->alat->kode_alat }} · Stok: {{ $item->alat->stok }}</span>
                                </td>
                                <td>{{ $item->jumlah }}</td>
                                <td>
                                    {{ $item->tgl_pinjam->format('d/m/Y') }}<br>
                                    <span class="text-muted">s/d {{ $item->tgl_kembali_rencana->format('d/m/Y') }}</span>
                                </td>
                                <td class="text-right">
                                    <div class="actions-inline" style="justify-content: flex-end;">
                                        <form method="POST" action="{{ route('admin.peminjaman.approve', $item->id_peminjaman) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Setujui peminjaman #{{ $item->id_peminjaman }}?')">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.peminjaman.reject', $item->id_peminjaman) }}">
                                            @csrf
                                            <input type="hidden" name="catatan" value="Ditolak oleh Petugas">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Tolak peminjaman #{{ $item->id_peminjaman }}?')">Tolak</button>
                                        </form>
                                    </div>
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
                <h3 class="card-title">Peminjaman Terlambat</h3>
                <p class="card-subtitle">Estimasi denda Rp 2.000 / hari / unit</p>
            </div>
            <a href="{{ route('admin.peminjaman.index', ['status' => 'disetujui']) }}" class="btn btn-sm btn-outline">Proses Kembali</a>
        </div>

        @if ($peminjamanTerlambat->isEmpty())
            <div class="empty-state">Tidak ada peminjaman aktif yang terlambat.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Peminjam</th>
                            <th>Alat</th>
                            <th>Terlambat</th>
                            <th>Estimasi Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peminjamanTerlambat as $late)
                            <tr>
                                <td class="mono">#{{ $late->id_peminjaman }}</td>
                                <td><strong>{{ $late->peminjam->nama_lengkap }}</strong></td>
                                <td>{{ $late->alat->nama_alat }} ({{ $late->jumlah }})</td>
                                <td><span class="badge badge-danger">{{ $late->hari_terlambat }} hari</span></td>
                                <td><strong>Rp {{ number_format((float) $late->estimasi_denda, 0, ',', '.') }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Unit Belum Terverifikasi Label</h3>
                <p class="card-subtitle">Verifikasi dengan memindai kode aset</p>
            </div>
            <a href="{{ route('admin.unit.index', ['verified' => '0']) }}" class="btn btn-sm btn-outline">Kelola Unit</a>
        </div>

        <form method="POST" action="{{ route('admin.unit.scan-verify') }}" class="actions-inline" style="margin-bottom: 12px;">
            @csrf
            <input type="text" name="kode_aset" placeholder="Scan / ketik kode aset (mis. PC-0001)" class="form-control" required>
            <button type="submit" class="btn btn-primary">Verifikasi</button>
        </form>

        @if ($unitBelumVerifikasi->isEmpty())
            <div class="empty-state">Semua unit sudah terverifikasi.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode Aset</th>
                            <th>Alat</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($unitBelumVerifikasi as $unit)
                            <tr>
                                <td class="mono"><strong>{{ $unit->kode_aset }}</strong></td>
                                <td>{{ $unit->alat->nama_alat ?? '-' }}</td>
                                <td>{{ $unit->lokasi ?: '-' }}</td>
                                <td><span class="badge badge-warning">{{ ucfirst($unit->status_unit) }}</span></td>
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
                <h3 class="card-title">Sesi Opname Berjalan</h3>
                <p class="card-subtitle">Lanjutkan pemindaian unit</p>
            </div>
            <a href="{{ route('admin.opname.index') }}" class="btn btn-sm btn-outline">Semua Opname</a>
        </div>

        @if ($opnameBerjalan->isEmpty())
            <div class="empty-state">Tidak ada sesi opname yang sedang berjalan.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Lokasi</th>
                            <th>Progres</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($opnameBerjalan as $opname)
                            <tr>
                                <td class="mono"><strong>{{ $opname->kode_opname }}</strong></td>
                                <td>{{ $opname->lokasi ?: 'Semua Lokasi' }}</td>
                                <td>
                                    <span class="badge badge-success">{{ $opname->terpindai_count }} terpindai</span>
                                    <span class="badge badge-danger">{{ $opname->hilang_count }} hilang</span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('admin.opname.show', $opname->id_opname) }}" class="btn btn-sm btn-outline">Buka</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
