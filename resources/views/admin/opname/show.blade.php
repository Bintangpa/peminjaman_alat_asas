@extends('layouts.admin')

@section('title', 'Opname ' . $opname->kode_opname)
@section('page_title', 'Sesi Stock Opname: ' . $opname->kode_opname)

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $opname->kode_opname }} — {{ $opname->lokasi ?: 'Semua Lokasi' }}</h2>
        <p>Tanggal: {{ $opname->tgl_opname->format('d/m/Y') }} · Petugas: {{ $opname->petugas->nama_lengkap }} · Status: <strong>{{ strtoupper($opname->status) }}</strong></p>
    </div>
    <a href="{{ route('admin.opname.index') }}" class="btn btn-outline">
        <x-icon name="arrow-left" size="15" />
        <span>Daftar Opname</span>
    </a>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Total Target Unit</span>
        <div class="stat-value">{{ $counts['total'] }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Terpindai</span>
        <div class="stat-value" style="color: var(--success);">{{ $counts['terpindai'] }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Belum Terpindai / Hilang</span>
        <div class="stat-value" style="color: var(--danger);">{{ $counts['hilang'] }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Salah Tempat</span>
        <div class="stat-value" style="color: var(--warning);">{{ $counts['salah_tempat'] }}</div>
    </div>
</div>

@if ($opname->status === 'berjalan')
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Pindai Label QR Unit</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.opname.scan', $opname->id_opname) }}" id="opnameScanForm" class="actions-inline">
                    @csrf
                    <input type="text" id="opnameKodeInput" name="kode_aset" class="form-control" style="flex:1;" placeholder="Scan QR / Ketik kode aset (mis. PC-0007)" autofocus required>
                    <button type="submit" class="btn btn-primary">Catat Scan</button>
                </form>
                <div style="margin-top: 12px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                    <button type="button" class="btn btn-sm btn-outline" id="btnToggleCam" onclick="toggleCameraScanner()">
                        <x-icon name="camera" size="15" />
                        <span>Pindai via Kamera</span>
                    </button>
                    <span class="text-muted" style="font-size: 12px;">Mendukung scanner USB, input manual, atau kamera HP/laptop (Chrome/Edge).</span>
                </div>
                <div id="cameraBox" style="display:none; margin-top: 12px;">
                    <video id="qrVideo" playsinline style="width:100%; max-height:240px; border-radius:8px; background:#000;"></video>
                    <div id="camStatus" class="form-hint"></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Selesaikan Sesi Opname</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.opname.finish', $opname->id_opname) }}">
                    @csrf
                    <p class="text-muted" style="margin-top:0;">
                        Unit yang masih berstatus <strong>belum terpindai</strong> saat sesi ditutup akan tercatat sebagai hilang pada laporan opname ini.
                    </p>
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:14px;font-size:13px;">
                        <input type="checkbox" name="tandai_hilang" value="1">
                        Ubah juga <code>status_unit</code> master unit yang tidak terpindai menjadi <strong>hilang</strong>
                    </label>
                    <button type="submit" class="btn btn-success" onclick="return confirm('Selesaikan sesi opname {{ $opname->kode_opname }}?')">
                        <x-icon name="check" size="15" />
                        <span>Selesaikan Opname</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Unit dalam Opname</h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Aset</th>
                    <th>Model Alat</th>
                    <th>Lokasi Terdaftar</th>
                    <th>Kelompok / Meja</th>
                    <th>Status Scan</th>
                    <th>Waktu Scan</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($opname->details as $d)
                    @php
                        $scanBadge = match($d->status_scan) {
                            'terpindai' => 'badge-success',
                            'salah_tempat' => 'badge-warning',
                            default => 'badge-danger',
                        };
                        $scanLabel = match($d->status_scan) {
                            'terpindai' => 'Terpindai',
                            'salah_tempat' => 'Salah Tempat',
                            default => 'Belum / Hilang',
                        };
                    @endphp
                    <tr>
                        <td class="mono"><strong>{{ $d->unit->kode_aset }}</strong></td>
                        <td>{{ $d->unit->alat->nama_alat }}</td>
                        <td>{{ $d->unit->lokasi ?: '-' }}</td>
                        <td class="mono">{{ $d->unit->kode_kelompok ?: '-' }}</td>
                        <td><span class="badge {{ $scanBadge }}">{{ $scanLabel }}</span></td>
                        <td class="mono">{{ $d->waktu_scan ? $d->waktu_scan->format('d/m/Y H:i:s') : '-' }}</td>
                        <td class="text-muted">{{ $d->catatan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Tidak ada unit pada sesi opname ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let camStream = null;
    let scanTimer = null;

    async function toggleCameraScanner() {
        const box = document.getElementById('cameraBox');
        const statusEl = document.getElementById('camStatus');
        const video = document.getElementById('qrVideo');

        if (camStream) {
            stopCamera();
            box.style.display = 'none';
            return;
        }

        if (!('BarcodeDetector' in window)) {
            box.style.display = 'block';
            statusEl.textContent = 'Browser ini belum mendukung BarcodeDetector API. Gunakan scanner USB atau ketik kode aset secara manual.';
            return;
        }

        try {
            camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = camStream;
            await video.play();
            box.style.display = 'block';
            statusEl.textContent = 'Arahkan kamera ke kode QR pada stiker unit...';

            const detector = new BarcodeDetector({ formats: ['qr_code', 'code_128', 'ean_13'] });
            scanTimer = setInterval(async () => {
                if (video.readyState !== video.HAVE_ENOUGH_DATA) return;
                const codes = await detector.detect(video);
                if (codes.length > 0 && codes[0].rawValue) {
                    const value = codes[0].rawValue.trim();
                    stopCamera();
                    document.getElementById('opnameKodeInput').value = value;
                    document.getElementById('opnameScanForm').submit();
                }
            }, 350);
        } catch (err) {
            box.style.display = 'block';
            statusEl.textContent = 'Tidak dapat mengakses kamera: ' + err.message;
        }
    }

    function stopCamera() {
        if (scanTimer) {
            clearInterval(scanTimer);
            scanTimer = null;
        }
        if (camStream) {
            camStream.getTracks().forEach(t => t.stop());
            camStream = null;
        }
    }
</script>
@endpush
