@extends('layouts.admin')

@section('title', 'Log Aktivitas')
@section('page_title', 'Audit Log Aktivitas')

@section('content')
<div class="page-header">
    <div>
        <h2>Riwayat Log Aktivitas</h2>
        <p>Gabungan catatan otomatis dari trigger MySQL (<span class="mono">trg_peminjaman_*</span>) dan aktivitas modul Admin.</p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.logs.index') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari aktivitas, keterangan, user...">
        <select name="aktivitas" class="form-control">
            <option value="">Semua Jenis Aktivitas</option>
            @foreach ($daftarAktivitas as $akt)
                <option value="{{ $akt }}" @selected($aktivitasFilter === $akt)>{{ $akt }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        @if ($search !== '' || $aktivitasFilter)
            <a href="{{ route('admin.logs.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Waktu</th>
                    <th>Aktor</th>
                    <th>Aktivitas</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="mono">#{{ $log->id_log }}</td>
                        <td class="mono">{{ $log->waktu?->format('d/m/Y H:i:s') }}</td>
                        <td>
                            @if ($log->user)
                                <strong>{{ $log->user->nama_lengkap }}</strong><br>
                                <span class="text-muted mono">{{ '@' . $log->user->username }} ({{ $log->user->role }})</span>
                            @else
                                <span class="text-muted">Sistem / User Terhapus</span>
                            @endif
                        </td>
                        <td><span class="badge badge-primary">{{ $log->aktivitas }}</span></td>
                        <td>{{ $log->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-state">Belum ada catatan aktivitas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links('admin.partials.pagination') }}
</div>
@endsection
