@extends('layouts.admin')

@section('title', 'Laporan Sistem')
@section('page_title', 'Laporan Peminjaman & Inventaris')

@section('content')
<div class="page-header">
    <div>
        <h2>Laporan Sistem Peminjaman Alat</h2>
        <p>Rekap resmi berbasis <span class="mono">v_laporan_peminjaman</span> dan <span class="mono">v_inventaris_alat</span>, siap cetak &amp; ekspor CSV.</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('admin.laporan.csv', request()->query()) }}" class="btn btn-outline">
            <x-icon name="download" size="15" />
            <span>Export CSV (Excel)</span>
        </a>
        <a href="{{ route('admin.laporan.print', request()->query()) }}" target="_blank" class="btn btn-primary">
            <x-icon name="printer" size="15" />
            <span>Cetak Laporan (A4)</span>
        </a>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="filter-bar">
        <select name="jenis" class="form-control" onchange="this.form.submit()">
            <option value="peminjaman" @selected($jenis === 'peminjaman')>Laporan Peminjaman &amp; Denda</option>
            <option value="inventaris" @selected($jenis === 'inventaris')>Laporan Inventaris Alat</option>
        </select>

        <select name="kategori" class="form-control">
            <option value="">Semua Kategori</option>
            @foreach ($kategoris as $kat)
                <option value="{{ $kat->id_kategori }}" @selected((string) $kategoriId === (string) $kat->id_kategori)>
                    {{ $kat->nama_kategori }}
                </option>
            @endforeach
        </select>

        @if ($jenis === 'peminjaman')
            <select name="status" class="form-control">
                <option value="">Semua Status</option>
                @foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dikembalikan' => 'Dikembalikan'] as $val => $lbl)
                    <option value="{{ $val }}" @selected($status === $val)>{{ $lbl }}</option>
                @endforeach
            </select>
            <input type="date" name="dari" value="{{ $dari }}" class="form-control" title="Tanggal pinjam dari">
            <input type="date" name="sampai" value="{{ $sampai }}" class="form-control" title="Tanggal pinjam sampai">
        @endif

        <button type="submit" class="btn btn-primary">Terapkan</button>
        <a href="{{ route('admin.laporan.index', ['jenis' => $jenis]) }}" class="btn btn-outline">Reset</a>
    </form>

    <div class="card-body" style="padding-bottom: 0;">
        @if ($jenis === 'inventaris')
            <div class="stats-grid" style="margin-bottom: 16px;">
                <div class="stat-card">
                    <span class="stat-label">Jenis Alat</span>
                    <div class="stat-value">{{ $summary['total_jenis'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Stok Tersedia</span>
                    <div class="stat-value" style="color: var(--success);">{{ $summary['stok_tersedia'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Sedang Dipinjam</span>
                    <div class="stat-value" style="color: var(--info);">{{ $summary['sedang_dipinjam'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Aset</span>
                    <div class="stat-value">{{ $summary['total_aset'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Unit Berlabel QR</span>
                    <div class="stat-value">{{ $summary['total_unit_berlabel'] }}</div>
                </div>
            </div>
        @else
            <div class="stats-grid" style="margin-bottom: 16px;">
                <div class="stat-card">
                    <span class="stat-label">Total Transaksi</span>
                    <div class="stat-value">{{ $summary['total_transaksi'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Unit Dipinjam</span>
                    <div class="stat-value">{{ $summary['total_unit_pinjam'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Sedang Dipinjam</span>
                    <div class="stat-value" style="color: var(--info);">{{ $summary['disetujui'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Dikembalikan</span>
                    <div class="stat-value" style="color: var(--success);">{{ $summary['dikembalikan'] }}</div>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Denda</span>
                    <div class="stat-value" style="color: var(--danger);">Rp {{ number_format((float) $summary['total_denda'], 0, ',', '.') }}</div>
                </div>
            </div>
        @endif
    </div>

    <div class="table-wrap">
        @if ($jenis === 'inventaris')
            <table>
                <thead>
                    <tr>
                        <th>Kode Alat</th>
                        <th>Barcode Pabrik</th>
                        <th>Nama Alat</th>
                        <th>Kategori</th>
                        <th>Kondisi</th>
                        <th>Stok Tersedia</th>
                        <th>Sedang Dipinjam</th>
                        <th>Total Aset</th>
                        <th>Unit Berlabel</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="mono"><strong>{{ $r->kode_alat }}</strong></td>
                            <td class="mono">{{ $r->barcode ?? '-' }}</td>
                            <td>{{ $r->nama_alat }}</td>
                            <td>{{ $r->nama_kategori }}</td>
                            <td>{{ ucfirst($r->kondisi) }}</td>
                            <td>{{ $r->stok_tersedia }}</td>
                            <td>{{ $r->sedang_dipinjam }}</td>
                            <td><strong>{{ $r->total_aset }}</strong></td>
                            <td>{{ $r->total_unit_berlabel }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-state">Tidak ada data inventaris.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @else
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
                        <th>Telat</th>
                        <th>Denda</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="mono">#{{ $r->id_peminjaman }}</td>
                            <td>{{ $r->nama_peminjam }}</td>
                            <td>{{ $r->nama_alat }} <span class="text-muted mono">({{ $r->kode_alat }})</span></td>
                            <td>{{ $r->nama_kategori }}</td>
                            <td>{{ $r->jumlah }}</td>
                            <td>{{ \Carbon\Carbon::parse($r->tgl_pinjam)->format('d/m/Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($r->tgl_kembali_rencana)->format('d/m/Y') }}</td>
                            <td>{{ $r->tgl_kembali ? \Carbon\Carbon::parse($r->tgl_kembali)->format('d/m/Y') : '-' }}</td>
                            <td>{{ $r->hari_terlambat ?? 0 }} hr</td>
                            <td><strong>Rp {{ number_format((float) $r->denda, 0, ',', '.') }}</strong></td>
                            <td>{{ ucfirst($r->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty-state">Tidak ada data peminjaman sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
