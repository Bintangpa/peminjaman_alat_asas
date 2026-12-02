@extends('layouts.admin')

@section('title', 'Peminjaman & Denda')
@section('page_title', 'Monitoring Peminjaman & Pengembalian')

@section('content')
<div class="page-header">
    <div>
        <h2>Laporan &amp; Kontrol Peminjaman</h2>
        <p>Menggunakan view <span class="mono">v_laporan_peminjaman</span> dan stored procedure (<span class="mono">sp_setujui_peminjaman</span>, <span class="mono">sp_tolak_peminjaman</span>, <span class="mono">sp_proses_pengembalian</span>).</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Total Transaksi</span>
        <div class="stat-value">{{ (int) ($ringkasan->total_transaksi ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Menunggu</span>
        <div class="stat-value" style="color: var(--warning);">{{ (int) ($ringkasan->menunggu ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Sedang Dipinjam</span>
        <div class="stat-value" style="color: var(--info);">{{ (int) ($ringkasan->disetujui ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Dikembalikan</span>
        <div class="stat-value" style="color: var(--success);">{{ (int) ($ringkasan->dikembalikan ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Denda</span>
        <div class="stat-value">Rp {{ number_format((float) ($ringkasan->total_denda ?? 0), 0, ',', '.') }}</div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.peminjaman.index') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari peminjam, alat, kode...">
        <select name="status" class="form-control">
            <option value="">Semua Status</option>
            @foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dikembalikan' => 'Dikembalikan'] as $val => $label)
                <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ $dari }}" class="form-control" title="Tanggal pinjam dari">
        <input type="date" name="sampai" value="{{ $sampai }}" class="form-control" title="Tanggal pinjam sampai">
        <button type="submit" class="btn btn-primary">Filter</button>
        @if ($search !== '' || $status || $dari || $sampai)
            <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Qty</th>
                    <th>Periode Pinjam</th>
                    <th>Pengembalian</th>
                    <th>Denda</th>
                    <th>Status &amp; Petugas</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($peminjamanList as $row)
                    @php
                        $terlambatAktif = $row->status === 'disetujui' && \Carbon\Carbon::parse($row->tgl_kembali_rencana)->lt(today());
                        $badge = match($row->status) {
                            'menunggu' => 'badge-warning',
                            'disetujui' => 'badge-info',
                            'dikembalikan' => 'badge-success',
                            default => 'badge-danger',
                        };
                    @endphp
                    <tr>
                        <td class="mono">#{{ $row->id_peminjaman }}</td>
                        <td><strong>{{ $row->nama_peminjam }}</strong></td>
                        <td>
                            <strong>{{ $row->nama_alat }}</strong><br>
                            <span class="text-muted mono">{{ $row->kode_alat }} · {{ $row->nama_kategori }}</span>
                            @php $unitsForLoan = $attachedUnits->get($row->id_peminjaman, collect()); @endphp
                            @if ($unitsForLoan->isNotEmpty())
                                <div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">
                                    @foreach ($unitsForLoan as $lu)
                                        <span class="badge badge-primary mono" style="font-size:10px;">{{ $lu->kode_aset }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td>{{ $row->jumlah }}</td>
                        <td>
                            {{ \Carbon\Carbon::parse($row->tgl_pinjam)->format('d/m/Y') }}<br>
                            <span class="text-muted">s/d {{ \Carbon\Carbon::parse($row->tgl_kembali_rencana)->format('d/m/Y') }}</span>
                            @if ($terlambatAktif)
                                <br><span class="badge badge-danger" style="margin-top: 3px;">Melewati Batas</span>
                            @endif
                        </td>
                        <td>
                            @if ($row->tgl_kembali)
                                {{ \Carbon\Carbon::parse($row->tgl_kembali)->format('d/m/Y') }}<br>
                                <span class="text-muted">
                                    Kondisi: {{ ucfirst($row->kondisi_kembali ?? '-') }}
                                    @if (($row->hari_terlambat ?? 0) > 0)
                                        · Telat {{ $row->hari_terlambat }} hari
                                    @endif
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <strong>Rp {{ number_format((float) $row->denda, 0, ',', '.') }}</strong>
                        </td>
                        <td>
                            <span class="badge {{ $badge }}">{{ ucfirst($row->status) }}</span>
                            @if ($row->nama_petugas)
                                <br><span class="text-muted" style="font-size: 11px;">Petugas: {{ $row->nama_petugas }}</span>
                            @endif
                            @if ($row->catatan_peminjaman)
                                <br><span class="text-muted" style="font-size: 11px;">Catatan: {{ $row->catatan_peminjaman }}</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="actions-inline" style="justify-content: flex-end;">
                                @if ($row->status === 'menunggu')
                                    <button type="button" class="btn btn-sm btn-outline" onclick="openAttachUnitModal({{ $row->id_peminjaman }}, '{{ $row->nama_alat }}')">Scan Unit</button>
                                    <form method="POST" action="{{ route('admin.peminjaman.approve', $row->id_peminjaman) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Setujui peminjaman #{{ $row->id_peminjaman }}?')">Setujui</button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="openRejectModal({{ $row->id_peminjaman }})">Tolak</button>
                                @elseif ($row->status === 'disetujui')
                                    @php
                                        $returnPayload = [
                                            'id' => $row->id_peminjaman,
                                            'peminjam' => $row->nama_peminjam,
                                            'alat' => $row->nama_alat,
                                            'kode_alat' => $row->kode_alat,
                                            'jumlah' => (int) $row->jumlah,
                                            'tgl_pinjam' => \Carbon\Carbon::parse($row->tgl_pinjam)->format('Y-m-d'),
                                            'tgl_pinjam_fmt' => \Carbon\Carbon::parse($row->tgl_pinjam)->format('d/m/Y'),
                                            'tgl_rencana' => \Carbon\Carbon::parse($row->tgl_kembali_rencana)->format('Y-m-d'),
                                            'tgl_rencana_fmt' => \Carbon\Carbon::parse($row->tgl_kembali_rencana)->format('d/m/Y'),
                                            'units' => $unitsForLoan->pluck('kode_aset')->values()->all(),
                                        ];
                                    @endphp
                                    <button type="button" class="btn btn-sm btn-outline" onclick="openAttachUnitModal({{ $row->id_peminjaman }}, '{{ addslashes($row->nama_alat) }}')">Scan Unit</button>
                                    <button type="button" class="btn btn-sm btn-primary" data-loan='@json($returnPayload)' onclick="openReturnModal(this)">Proses Kembali</button>
                                @elseif ($row->status === 'dikembalikan')
                                    <a href="{{ route('admin.peminjaman.nota', $row->id_peminjaman) }}" class="btn btn-sm btn-outline">
                                        <x-icon name="file-text" size="14" />
                                        <span>Nota</span>
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty-state">Tidak ada data peminjaman sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $peminjamanList->links('admin.partials.pagination') }}
</div>

{{-- Modal Tolak Peminjaman --}}
<div class="modal-backdrop" id="rejectModal">
    <div class="modal-box">
        <div class="card-header">
            <h3 class="card-title">Tolak Pengajuan Peminjaman</h3>
            <button type="button" class="btn btn-sm btn-outline" onclick="closeModals()" aria-label="Tutup"><x-icon name="x" size="15" /></button>
        </div>
        <form method="POST" id="rejectForm">
            @csrf
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="rejectCatatan">Alasan / Catatan Penolakan</label>
                    <input type="text" id="rejectCatatan" name="catatan" class="form-control" maxlength="255" placeholder="Contoh: Stok sedang dipakai praktikum">
                </div>
                <div class="actions-inline">
                    <button type="submit" class="btn btn-danger">Konfirmasi Tolak</button>
                    <button type="button" class="btn btn-outline" onclick="closeModals()">Batal</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Proses Pengembalian --}}
<div class="modal-backdrop" id="returnModal">
    <div class="modal-box">
        <div class="card-header">
            <h3 class="card-title">Proses Pengembalian Alat</h3>
            <button type="button" class="btn btn-sm btn-outline" onclick="closeModals()" aria-label="Tutup"><x-icon name="x" size="15" /></button>
        </div>
        <form method="POST" id="returnForm">
            @csrf
            <div class="card-body">
                <div id="returnDetailBox" style="border: 1px solid var(--border); border-radius: 8px; padding: 12px; background: var(--surface-muted); margin-bottom: 14px; font-size: 13px;"></div>
                <div class="form-group">
                    <label class="form-label" for="tgl_kembali">Tanggal Kembali Aktual *</label>
                    <input type="date" id="tgl_kembali" name="tgl_kembali" class="form-control" value="{{ now()->toDateString() }}" required onchange="updateFinePreview()" oninput="updateFinePreview()">
                </div>
                <div id="returnFinePreview" class="alert" style="margin-bottom: 14px; font-size: 13px;"></div>
                <div class="form-group">
                    <label class="form-label" for="kondisi_kembali">Kondisi Alat Saat Kembali *</label>
                    <select id="kondisi_kembali" name="kondisi_kembali" class="form-control" required>
                        <option value="baik">Baik</option>
                        <option value="rusak ringan">Rusak Ringan</option>
                        <option value="rusak berat">Rusak Berat</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="returnCatatan">Catatan Tambahan</label>
                    <input type="text" id="returnCatatan" name="catatan" class="form-control" maxlength="255" placeholder="Opsional">
                </div>
                <div class="actions-inline">
                    <button type="submit" class="btn btn-primary">Simpan Pengembalian</button>
                    <button type="button" class="btn btn-outline" onclick="closeModals()">Batal</button>
                </div>
            </div>
        </form>
    </div>
</div>
{{-- Modal Scan Unit Peminjaman --}}
<div class="modal-backdrop" id="attachUnitModal">
    <div class="modal-box">
        <div class="card-header">
            <h3 class="card-title">Scan / Tautkan Unit ke Peminjaman</h3>
            <button type="button" class="btn btn-sm btn-outline" onclick="closeModals()" aria-label="Tutup"><x-icon name="x" size="15" /></button>
        </div>
        <form method="POST" id="attachUnitForm">
            @csrf
            <div class="card-body">
                <p id="attachUnitInfo" class="text-muted" style="margin-top: 0;"></p>
                <div class="form-group">
                    <label class="form-label" for="attachKodeAset">Kode Aset Unit *</label>
                    <input type="text" id="attachKodeAset" name="kode_aset" class="form-control mono" maxlength="25" placeholder="Scan QR / ketik mis. LPT-0001" required>
                </div>
                <div class="actions-inline">
                    <button type="submit" class="btn btn-primary">Tautkan Unit</button>
                    <button type="button" class="btn btn-outline" onclick="closeModals()">Batal</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAttachUnitModal(id, namaAlat) {
        const form = document.getElementById('attachUnitForm');
        form.action = "{{ url('/admin/peminjaman') }}/" + id + "/attach-unit";
        document.getElementById('attachUnitInfo').textContent = 'Peminjaman #' + id + ' — ' + namaAlat + '. Pindai label QR unit yang dipinjamkan.';
        document.getElementById('attachUnitModal').classList.add('open');
        setTimeout(() => document.getElementById('attachKodeAset').focus(), 50);
    }

    function openRejectModal(id) {
        const form = document.getElementById('rejectForm');
        form.action = "{{ url('/admin/peminjaman') }}/" + id + "/reject";
        document.getElementById('rejectModal').classList.add('open');
    }

    let activeReturnLoan = null;

    function openReturnModal(btn) {
        const loan = JSON.parse(btn.getAttribute('data-loan'));
        activeReturnLoan = loan;

        const form = document.getElementById('returnForm');
        form.action = "{{ url('/admin/peminjaman') }}/" + loan.id + "/return";

        const unitsText = loan.units && loan.units.length > 0
            ? loan.units.join(', ')
            : 'Tidak ada unit spesifik tertaut';

        const box = document.getElementById('returnDetailBox');
        box.innerHTML = '';
        const rows = [
            ['ID Peminjaman', '#' + loan.id],
            ['Peminjam', loan.peminjam],
            ['Alat', loan.alat + ' (' + loan.kode_alat + ')'],
            ['Unit Fisik', unitsText],
            ['Jumlah', loan.jumlah + ' unit'],
            ['Periode Pinjam', loan.tgl_pinjam_fmt + ' s/d ' + loan.tgl_rencana_fmt],
        ];
        rows.forEach(([label, value]) => {
            const line = document.createElement('div');
            line.style.display = 'flex';
            line.style.justifyContent = 'space-between';
            line.style.gap = '8px';
            line.style.padding = '2px 0';
            const k = document.createElement('span');
            k.className = 'text-muted';
            k.textContent = label + ':';
            const v = document.createElement('strong');
            v.textContent = value;
            line.appendChild(k);
            line.appendChild(v);
            box.appendChild(line);
        });

        updateFinePreview();
        document.getElementById('returnModal').classList.add('open');
    }

    function updateFinePreview() {
        const el = document.getElementById('returnFinePreview');
        const tglEl = document.getElementById('tgl_kembali');
        if (!el || !tglEl || !activeReturnLoan || !tglEl.value) return;

        const rencana = new Date(activeReturnLoan.tgl_rencana + 'T00:00:00');
        const aktual = new Date(tglEl.value + 'T00:00:00');
        const diffDays = Math.max(0, Math.round((aktual - rencana) / (1000 * 60 * 60 * 24)));
        const denda = diffDays * activeReturnLoan.jumlah * 2000;

        if (diffDays > 0) {
            el.className = 'alert alert-danger';
            el.innerHTML = '<strong>Terlambat ' + diffDays + ' hari</strong> · Estimasi denda: <strong>Rp ' + denda.toLocaleString('id-ID') + '</strong> (' + diffDays + ' hari × ' + activeReturnLoan.jumlah + ' unit × Rp 2.000)';
        } else {
            el.className = 'alert alert-success';
            el.innerHTML = '<strong>Tepat Waktu</strong> · Tidak ada denda keterlambatan (Rp 0).';
        }
    }

    function closeModals() {
        document.getElementById('attachUnitModal').classList.remove('open');
        document.getElementById('rejectModal').classList.remove('open');
        document.getElementById('returnModal').classList.remove('open');
    }
</script>
@endpush
