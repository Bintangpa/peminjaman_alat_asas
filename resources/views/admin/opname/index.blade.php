@extends('layouts.admin')

@section('title', 'Stock Opname')
@section('page_title', 'Stock Opname Unit Berlabel')

@section('content')
<div class="page-header">
    <div>
        <h2>Stock Opname Berkala</h2>
        <p>Pindai semua label unit di lab untuk mendeteksi unit hilang atau salah tempat.</p>
    </div>
</div>

<div class="grid-dashboard">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Riwayat Sesi Opname</h3>
                <p class="card-subtitle">Klik "Buka Scan" pada sesi berjalan untuk memindai label QR unit.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Opname</th>
                        <th>Lokasi</th>
                        <th>Tanggal</th>
                        <th>Hasil Scan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($opnames as $op)
                        <tr>
                            <td class="mono"><strong>{{ $op->kode_opname }}</strong></td>
                            <td>{{ $op->lokasi ?: 'Semua Lokasi' }}</td>
                            <td>{{ $op->tgl_opname->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge badge-success">{{ $op->terpindai_count }} terpindai</span>
                                <span class="badge badge-danger">{{ $op->hilang_count }} belum/hilang</span>
                                @if ($op->salah_tempat_count > 0)
                                    <span class="badge badge-warning">{{ $op->salah_tempat_count }} salah tempat</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $op->status === 'selesai' ? 'badge-success' : 'badge-info' }}">
                                    {{ ucfirst($op->status) }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.opname.show', $op->id_opname) }}" class="btn btn-sm btn-primary">
                                    {{ $op->status === 'berjalan' ? 'Buka Scan' : 'Lihat Hasil' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">Belum ada sesi opname. Mulai sesi baru di panel samping.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $opnames->links('admin.partials.pagination') }}
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Mulai Sesi Opname Baru</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.opname.store') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="lokasi">Target Lokasi Lab</label>
                    <select id="lokasi" name="lokasi" class="form-control">
                        <option value="">-- Semua Lokasi --</option>
                        @foreach ($lokasiList as $lok)
                            <option value="{{ $lok }}">{{ $lok }}</option>
                        @endforeach
                    </select>
                    <div class="form-hint">Unit berstatus selain afkir pada lokasi terpilih otomatis masuk daftar cek opname.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="tgl_opname">Tanggal Opname *</label>
                    <input type="date" id="tgl_opname" name="tgl_opname" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="catatan">Catatan</label>
                    <input type="text" id="catatan" name="catatan" class="form-control" maxlength="255" placeholder="Contoh: Opname akhir semester Lab RPL 1">
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">Mulai Sesi Opname</button>
            </form>
        </div>
    </div>
</div>
@endsection
