@extends('layouts.admin')

@section('title', 'Backup & Restore SQL')
@section('page_title', 'Backup & Restore Database SQL')

@section('content')
<div class="page-header">
    <div>
        <h2>Backup &amp; Restore Database (<span class="mono">{{ $dbName }}</span>)</h2>
        <p>Ekspor file <span class="mono">.sql</span> lengkap dengan tabel, view, trigger, function, dan stored procedure.</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('admin.backup.download-now') }}" class="btn btn-outline">
            <x-icon name="download" size="15" />
            <span>Download SQL Langsung</span>
        </a>
        <form method="POST" action="{{ route('admin.backup.store') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-primary">
                <x-icon name="database" size="15" />
                <span>Buat &amp; Simpan Backup</span>
            </button>
        </form>
    </div>
</div>

<div class="grid-dashboard">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Daftar File Backup Tersimpan</h3>
                <p class="card-subtitle">Disimpan di <span class="mono">storage/app/backups/</span></p>
            </div>
        </div>

        @if ($backups === [])
            <div class="empty-state">Belum ada file backup tersimpan. Klik <strong>Buat &amp; Simpan Backup</strong> untuk membuat arsip SQL.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama File</th>
                            <th>Ukuran</th>
                            <th>Waktu Dibuat</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($backups as $b)
                            <tr>
                                <td class="mono"><strong>{{ $b['name'] }}</strong></td>
                                <td>{{ number_format($b['size'] / 1024, 1) }} KB</td>
                                <td>{{ date('d/m/Y H:i:s', $b['modified_at']) }}</td>
                                <td class="text-right">
                                    <div class="actions-inline" style="justify-content: flex-end;">
                                        <a href="{{ route('admin.backup.download', $b['name']) }}" class="btn btn-sm btn-outline">
                                            <x-icon name="download" size="14" />
                                            <span>Download</span>
                                        </a>
                                        <form method="POST" action="{{ route('admin.backup.destroy', $b['name']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus file backup {{ $b['name'] }}?')">Hapus</button>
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
                <h3 class="card-title">Restore Database dari File SQL</h3>
                <p class="card-subtitle">Unggah file <span class="mono">.sql</span> hasil backup</p>
            </div>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                <strong>Perhatian:</strong> Proses restore akan menimpa tabel dan data yang ada di database <span class="mono">{{ $dbName }}</span>. Pastikan Anda sudah membuat backup terbaru sebelum restore.
            </div>

            <form method="POST" action="{{ route('admin.backup.restore') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="sql_file">Pilih File Backup (.sql) *</label>
                    <input type="file" id="sql_file" name="sql_file" class="form-control" accept=".sql" required>
                    @error('sql_file') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label style="display:flex;align-items:flex-start;gap:8px;font-size:13px;">
                        <input type="checkbox" name="confirm_restore" value="1" required>
                        <span>Saya memahami bahwa proses restore akan menimpa data saat ini di <span class="mono">{{ $dbName }}</span>.</span>
                    </label>
                    @error('confirm_restore') <div class="form-error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-danger" style="width:100%;" onclick="return confirm('Yakin ingin me-restore database sekarang?')">
                    <x-icon name="upload" size="15" />
                    <span>Jalankan Restore SQL</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
