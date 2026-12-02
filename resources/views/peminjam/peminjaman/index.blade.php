@extends('layouts.admin')

@section('title', 'Riwayat Peminjaman')
@section('page_title', 'Riwayat Peminjaman Saya')

@section('content')
<div class="page-header">
    <div>
        <h2>Daftar Pengajuan &amp; Riwayat Peminjaman</h2>
        <p>Kuota peminjaman aktif Anda: <strong>{{ $pinjamAktif }} / 3</strong>. Denda keterlambatan: Rp 2.000/hari/unit.</p>
    </div>
    @if ($pinjamAktif < 3)
        <button type="button" class="btn btn-primary" onclick="document.getElementById('ajukanBaruModal').classList.add('open')">
            + Ajukan Peminjaman Baru
        </button>
    @endif
</div>

<div class="card">
    <form method="GET" action="{{ route('peminjam.peminjaman.index') }}" class="filter-bar">
        <select name="status" class="form-control">
            <option value="">Semua Status</option>
            @foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dikembalikan' => 'Dikembalikan'] as $val => $lbl)
                <option value="{{ $val }}" @selected($status === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        @if ($status)
            <a href="{{ route('peminjam.peminjaman.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Alat &amp; Unit</th>
                    <th>Qty</th>
                    <th>Periode Pinjam</th>
                    <th>Pengembalian &amp; Denda</th>
                    <th>Status &amp; Catatan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($peminjamanList as $row)
                    @php
                        $badge = match($row->status) {
                            'menunggu' => 'badge-warning',
                            'disetujui' => 'badge-info',
                            'dikembalikan' => 'badge-success',
                            default => 'badge-danger',
                        };
                    @endphp
                    <tr>
                        <td class="mono">#{{ $row->id_peminjaman }}</td>
                        <td>
                            <strong>{{ $row->alat->nama_alat }}</strong><br>
                            <span class="text-muted mono">{{ $row->alat->kode_alat }} · {{ $row->alat->kategori->nama_kategori }}</span>
                            @if ($row->peminjamanUnits->isNotEmpty())
                                <div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">
                                    @foreach ($row->peminjamanUnits as $pu)
                                        <span class="badge badge-primary mono" style="font-size:10px;">{{ $pu->unit->kode_aset }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td>{{ $row->jumlah }}</td>
                        <td>
                            {{ $row->tgl_pinjam->format('d/m/Y') }}<br>
                            <span class="text-muted">s/d {{ $row->tgl_kembali_rencana->format('d/m/Y') }}</span>
                        </td>
                        <td>
                            @if ($row->pengembalian)
                                {{ $row->pengembalian->tgl_kembali->format('d/m/Y') }}<br>
                                <span class="text-muted">
                                    Denda: <strong>Rp {{ number_format((float) $row->pengembalian->denda, 0, ',', '.') }}</strong>
                                    @if ($row->pengembalian->hari_terlambat > 0)
                                        ({{ $row->pengembalian->hari_terlambat }} hari)
                                    @endif
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $badge }}">{{ ucfirst($row->status) }}</span>
                            @if ($row->petugas)
                                <br><span class="text-muted" style="font-size:11px;">Petugas: {{ $row->petugas->nama_lengkap }}</span>
                            @endif
                            @if ($row->catatan)
                                <br><span class="text-muted" style="font-size:11px;">Catatan: {{ $row->catatan }}</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if ($row->status === 'menunggu')
                                <form method="POST" action="{{ route('peminjam.peminjaman.cancel', $row->id_peminjaman) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Batalkan pengajuan #{{ $row->id_peminjaman }}?')">Batalkan</button>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada riwayat peminjaman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $peminjamanList->links('admin.partials.pagination') }}
</div>

{{-- Modal Ajukan Baru --}}
<div class="modal-backdrop" id="ajukanBaruModal">
    <div class="modal-box">
        <div class="card-header">
            <h3 class="card-title">Ajukan Peminjaman Baru</h3>
            <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('ajukanBaruModal').classList.remove('open')" aria-label="Tutup"><x-icon name="x" size="15" /></button>
        </div>
        <form method="POST" action="{{ route('peminjam.peminjaman.store') }}">
            @csrf
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="id_alat">Pilih Alat *</label>
                    <select id="id_alat" name="id_alat" class="form-control" required>
                        <option value="">-- Pilih Alat --</option>
                        @foreach ($alatTersedia as $alat)
                            <option value="{{ $alat->id_alat }}">
                                {{ $alat->nama_alat }} (Stok: {{ $alat->stok }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="jumlah">Jumlah *</label>
                    <input type="number" id="jumlah" name="jumlah" class="form-control" min="1" value="1" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="tgl_pinjam">Tanggal Pinjam *</label>
                        <input type="date" id="tgl_pinjam" name="tgl_pinjam" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tgl_kembali_rencana">Rencana Kembali *</label>
                        <input type="date" id="tgl_kembali_rencana" name="tgl_kembali_rencana" class="form-control" value="{{ now()->addDays(2)->toDateString() }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="catatan">Keperluan / Catatan</label>
                    <input type="text" id="catatan" name="catatan" class="form-control" maxlength="255" placeholder="Opsional">
                </div>
                <div class="actions-inline">
                    <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('ajukanBaruModal').classList.remove('open')">Batal</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
