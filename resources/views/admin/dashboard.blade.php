@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Administrator')

@section('content')
<div class="page-header">
    <div>
        <h2>Ringkasan Sistem Inventaris &amp; Peminjaman</h2>
        <p>Pantau stok alat, status peminjaman, keterlambatan, pengguna, dan log aktivitas secara real-time.</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('admin.alat.create') }}" class="btn btn-primary">+ Tambah Alat</a>
        <a href="{{ route('admin.users.create') }}" class="btn btn-outline">+ Tambah User</a>
    </div>
</div>

@if ($peminjamanTerlambat->isNotEmpty())
    <div class="alert alert-warning">
        <strong>Perhatian:</strong> Terdapat <strong>{{ $peminjamanTerlambat->count() }}</strong> peminjaman aktif yang melewati tanggal kembali rencana.
        <a href="{{ route('admin.peminjaman.index', ['status' => 'disetujui']) }}" style="text-decoration: underline; margin-left: 6px; display:inline-flex; align-items:center; gap:4px;">Lihat detail <x-icon name="arrow-right" size="14" /></a>
    </div>
@endif

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Aset Alat</span>
            <span class="stat-icon indigo"><x-icon name="package" /></span>
        </div>
        <div class="stat-value">{{ number_format((int) $inventarisSummary->total_aset) }}</div>
        <div class="stat-sub">
            {{ $inventarisSummary->total_jenis_alat }} jenis alat · {{ $inventarisSummary->total_stok_tersedia }} tersedia · {{ $inventarisSummary->total_sedang_dipinjam }} dipinjam
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Menunggu Persetujuan</span>
            <span class="stat-icon amber"><x-icon name="clock" /></span>
        </div>
        <div class="stat-value">{{ (int) ($statusCounts['menunggu'] ?? 0) }}</div>
        <div class="stat-sub">
            {{ (int) ($statusCounts['disetujui'] ?? 0) }} disetujui · {{ (int) ($statusCounts['dikembalikan'] ?? 0) }} dikembalikan
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Peminjaman Terlambat</span>
            <span class="stat-icon rose"><x-icon name="alert-triangle" /></span>
        </div>
        <div class="stat-value">{{ $peminjamanTerlambat->count() }}</div>
        <div class="stat-sub">
            Total denda tercatat: Rp {{ number_format($totalDenda, 0, ',', '.') }} ({{ $totalPengembalian }} pengembalian)
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Pengguna Terdaftar</span>
            <span class="stat-icon emerald"><x-icon name="users" /></span>
        </div>
        <div class="stat-value">{{ $userStats['total'] }}</div>
        <div class="stat-sub">
            {{ $userStats['aktif'] }} aktif · {{ $userStats['admin'] }} admin, {{ $userStats['petugas'] }} petugas, {{ $userStats['peminjam'] }} peminjam
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Kategori &amp; Kondisi</span>
            <span class="stat-icon sky"><x-icon name="tag" /></span>
        </div>
        <div class="stat-value">{{ $totalKategori }}</div>
        <div class="stat-sub">
            {{ $alatRusakCount }} jenis alat berstatus rusak ringan/berat
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Unit Fisik &amp; Label QR</span>
            <span class="stat-icon indigo"><x-icon name="qr-code" /></span>
        </div>
        <div class="stat-value">{{ (int) ($unitSummary->total_unit ?? 0) }}</div>
        <div class="stat-sub">
            {{ (int) ($unitSummary->terverifikasi ?? 0) }} terverifikasi · {{ (int) ($unitSummary->belum_verifikasi ?? 0) }} belum scan
        </div>
    </div>
</div>

<div class="grid-dashboard">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Pengajuan Menunggu Persetujuan</h3>
                <p class="card-subtitle">Dapat langsung disetujui atau ditolak via stored procedure</p>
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
                                            <input type="hidden" name="catatan" value="Ditolak oleh Admin">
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
                <h3 class="card-title">Log Aktivitas Terbaru</h3>
                <p class="card-subtitle">Rekaman trigger &amp; aktivitas admin</p>
            </div>
            <a href="{{ route('admin.logs.index') }}" class="btn btn-sm btn-outline">Lihat Semua</a>
        </div>

        @if ($logTerbaru->isEmpty())
            <div class="empty-state">Belum ada log aktivitas.</div>
        @else
            <ul class="feed-list">
                @foreach ($logTerbaru as $log)
                    <li class="feed-item">
                        <div>
                            <div class="feed-title">{{ $log->aktivitas }}</div>
                            <div class="feed-desc">
                                {{ $log->keterangan }}
                                @if ($log->user)
                                    · oleh <strong>{{ $log->user->nama_lengkap }}</strong>
                                @endif
                            </div>
                        </div>
                        <div class="feed-time">{{ $log->waktu?->format('d/m H:i') }}</div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Ringkasan Kategori Alat</h3>
                <p class="card-subtitle">Jumlah jenis &amp; total stok tersedia per kategori</p>
            </div>
            <a href="{{ route('admin.kategori.index') }}" class="btn btn-sm btn-outline">Kelola Kategori</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Jenis Alat</th>
                        <th>Stok Tersedia</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kategoriRingkasan as $kat)
                        <tr>
                            <td><strong>{{ $kat->nama_kategori }}</strong></td>
                            <td>{{ $kat->alat_count }} jenis</td>
                            <td>{{ (int) ($kat->alat_sum_stok ?? 0) }} unit</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Alat Stok Rendah (&le; 3 Unit)</h3>
                <p class="card-subtitle">Sumber data: view <span class="mono">v_inventaris_alat</span></p>
            </div>
            <a href="{{ route('admin.alat.index') }}" class="btn btn-sm btn-outline">Kelola Alat</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Alat</th>
                        <th>Tersedia</th>
                        <th>Dipinjam</th>
                        <th>Kondisi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stokMenipis as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->nama_alat }}</strong><br>
                                <span class="text-muted mono">{{ $item->kode_alat }}</span>
                            </td>
                            <td><span class="badge badge-warning">{{ $item->stok_tersedia }}</span></td>
                            <td>{{ $item->sedang_dipinjam }}</td>
                            <td>
                                @php
                                    $kondisiBadge = match($item->kondisi) {
                                        'baik' => 'badge-success',
                                        'rusak ringan' => 'badge-warning',
                                        default => 'badge-danger',
                                    };
                                @endphp
                                <span class="badge {{ $kondisiBadge }}">{{ ucfirst($item->kondisi) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Semua stok alat masih aman (&gt; 3 unit).</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Peminjaman Melewati Batas Kembali</h3>
                <p class="card-subtitle">Estimasi denda dihitung via <span class="mono">fn_hitung_denda</span> (Rp 2.000/hari/unit)</p>
            </div>
            <a href="{{ route('admin.peminjaman.index', ['status' => 'disetujui']) }}" class="btn btn-sm btn-outline">Proses Kembali</a>
        </div>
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
                    @forelse ($peminjamanTerlambat as $late)
                        <tr>
                            <td class="mono">#{{ $late->id_peminjaman }}</td>
                            <td><strong>{{ $late->nama_peminjam }}</strong></td>
                            <td>{{ $late->nama_alat }} ({{ $late->jumlah }})</td>
                            <td><span class="badge badge-danger">{{ $late->hari_terlambat }} hari</span></td>
                            <td><strong>Rp {{ number_format((float) $late->estimasi_denda, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">Tidak ada peminjaman aktif yang terlambat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Rekap Kuota &amp; Denda Peminjam</h3>
                <p class="card-subtitle">Kuota aktif dari <span class="mono">fn_pinjam_aktif</span> (maks. 3 aktif)</p>
            </div>
            <a href="{{ route('admin.users.index', ['role' => 'peminjam']) }}" class="btn btn-sm btn-outline">Lihat Peminjam</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th>Pinjam Aktif</th>
                        <th>Total Ajuan</th>
                        <th>Total Denda</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekapPeminjam as $pm)
                        <tr>
                            <td>
                                <strong>{{ $pm->nama_lengkap }}</strong><br>
                                <span class="text-muted mono">{{ '@' . $pm->username }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $pm->pinjam_aktif >= 3 ? 'badge-danger' : 'badge-info' }}">
                                    {{ $pm->pinjam_aktif }} / 3
                                </span>
                            </td>
                            <td>{{ $pm->total_peminjaman }}</td>
                            <td>Rp {{ number_format((float) $pm->total_denda, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Belum ada data peminjam.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Transaksi Peminjaman Terbaru</h3>
            <p class="card-subtitle">Sumber data: view <span class="mono">v_laporan_peminjaman</span></p>
        </div>
        <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-sm btn-outline">Buka Laporan Lengkap</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Kategori</th>
                    <th>Qty</th>
                    <th>Tgl Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Tgl Kembali</th>
                    <th>Denda</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($laporanTerbaru as $row)
                    <tr>
                        <td class="mono">#{{ $row->id_peminjaman }}</td>
                        <td>{{ $row->nama_peminjam }}</td>
                        <td>{{ $row->nama_alat }}</td>
                        <td>{{ $row->nama_kategori }}</td>
                        <td>{{ $row->jumlah }}</td>
                        <td>{{ \Carbon\Carbon::parse($row->tgl_pinjam)->format('d/m/Y') }}</td>
                        <td>{{ \Carbon\Carbon::parse($row->tgl_kembali_rencana)->format('d/m/Y') }}</td>
                        <td>{{ $row->tgl_kembali ? \Carbon\Carbon::parse($row->tgl_kembali)->format('d/m/Y') : '-' }}</td>
                        <td>Rp {{ number_format((float) $row->denda, 0, ',', '.') }}</td>
                        <td>
                            @php
                                $statusBadge = match($row->status) {
                                    'menunggu' => 'badge-warning',
                                    'disetujui' => 'badge-info',
                                    'dikembalikan' => 'badge-success',
                                    default => 'badge-danger',
                                };
                            @endphp
                            <span class="badge {{ $statusBadge }}">{{ ucfirst($row->status) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-muted">Belum ada transaksi peminjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
