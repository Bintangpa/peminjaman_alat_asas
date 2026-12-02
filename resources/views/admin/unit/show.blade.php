@extends('layouts.admin')

@section('title', 'Detail Unit ' . $unit->kode_aset)
@section('page_title', 'Detail Unit & Label QR: ' . $unit->kode_aset)

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $unit->kode_aset }} — {{ $unit->alat->nama_alat }}</h2>
        <p>Tiga lapis identitas: Barcode Pabrik (<span class="mono">{{ $unit->alat->barcode ?? '-' }}</span>) · Kode Aset (<span class="mono">{{ $unit->kode_aset }}</span>) · No. Seri (<span class="mono">{{ $unit->nomor_seri ?: '-' }}</span>)</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('admin.unit.pdf', ['ids' => [$unit->id_unit]]) }}" target="_blank" class="btn btn-primary">
            <x-icon name="file-text" size="15" />
            <span>Download PDF Stiker</span>
        </a>
        <a href="{{ route('admin.unit.print', ['ids' => [$unit->id_unit]]) }}" target="_blank" class="btn btn-outline">
            <x-icon name="printer" size="15" />
            <span>Print Label</span>
        </a>
        <a href="{{ route('admin.unit.edit', $unit->id_unit) }}" class="btn btn-outline">Edit Unit</a>
        <a href="{{ route('admin.unit.index') }}" class="btn btn-outline">
            <x-icon name="arrow-left" size="15" />
            <span>Kembali</span>
        </a>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Pratinjau Stiker Label QR</h3>
            <span class="badge badge-info mono">{{ $unit->alat->prefixInfo?->ukuran_label ?? '50x25' }} mm</span>
        </div>
        <div class="card-body">
            <div style="border: 2px solid #0f172a; border-radius: 8px; max-width: 340px; margin: 0 auto; overflow: hidden; background: #fff;">
                <div style="padding: 8px 12px 4px; font-size: 11px; font-weight: 800; letter-spacing: 0.06em; border-bottom: 1px solid #e2e8f0;">
                    SMK PGRI 2 PONOROGO
                </div>
                <div style="display: flex; align-items: center; gap: 12px; padding: 10px 12px;">
                    <img src="{{ $qrDataUri }}" alt="QR {{ $unit->kode_aset }}" style="width: 82px; height: 82px; flex-shrink: 0;">
                    <div style="min-width: 0;">
                        <div class="mono" style="font-size: 19px; font-weight: 800; line-height: 1.1;">{{ $unit->kode_aset }}</div>
                        <div style="font-size: 12px; font-weight: 600; margin-top: 3px;">{{ $unit->alat->nama_alat }}</div>
                        <div style="font-size: 11px; color: #475569;">{{ $unit->lokasi ?: 'Lokasi belum diset' }}</div>
                        @if ($unit->kode_kelompok)
                            <div class="mono" style="font-size: 11px; color: #0f172a; margin-top: 2px;">Meja {{ $unit->kode_kelompok }}</div>
                        @endif
                    </div>
                </div>
                <div style="height: 8px; background: {{ $unit->alat->kategori->warna_label ?? '#2563eb' }};"></div>
            </div>

            <div class="alert alert-warning" style="margin-top: 16px; margin-bottom: 0;">
                <strong>Aturan Penempatan ({{ $unit->alat->prefixInfo?->nama_jenis ?? $unit->alat->kategori->nama_kategori }}):</strong><br>
                {{ $unit->alat->prefixInfo?->penempatan_label ?? 'Tempelkan pada posisi standar kategori agar mudah dipindai.' }}
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Informasi &amp; Verifikasi Unit</h3>
            @if ($unit->label_terverifikasi)
                <span class="badge badge-success">Label Terverifikasi</span>
            @else
                <form method="POST" action="{{ route('admin.unit.verify', $unit->id_unit) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success">Tandai Label Terbaca</button>
                </form>
            @endif
        </div>
        <div class="card-body">
            <table>
                <tbody>
                    <tr><th>Kode Aset</th><td class="mono"><strong>{{ $unit->kode_aset }}</strong></td></tr>
                    <tr><th>Model Alat</th><td>{{ $unit->alat->nama_alat }} ({{ $unit->alat->kode_alat }})</td></tr>
                    <tr><th>Barcode Pabrik (EAN/UPC)</th><td class="mono">{{ $unit->alat->barcode ?? '-' }}</td></tr>
                    <tr><th>Nomor Seri</th><td class="mono">{{ $unit->nomor_seri ?: '-' }}</td></tr>
                    <tr><th>Lokasi / Kelompok</th><td>{{ $unit->lokasi ?: '-' }} {{ $unit->kode_kelompok ? '· Kelompok ' . $unit->kode_kelompok : '' }}</td></tr>
                    <tr><th>Tahun Perolehan</th><td>{{ $unit->tahun_perolehan ?: '-' }}</td></tr>
                    <tr><th>Kondisi / Status</th><td>{{ ucfirst($unit->kondisi) }} / {{ ucfirst($unit->status_unit) }}</td></tr>
                    <tr>
                        <th>Verifikasi Scan</th>
                        <td>
                            @if ($unit->label_terverifikasi)
                                Terverifikasi pada {{ $unit->verified_at?->format('d/m/Y H:i') }}
                                @if ($unit->verifier)
                                    oleh {{ $unit->verifier->nama_lengkap }}
                                @endif
                            @else
                                Belum diverifikasi setelah penempelan
                            @endif
                        </td>
                    </tr>
                    <tr><th>Catatan</th><td>{{ $unit->catatan ?: '-' }}</td></tr>
                </tbody>
            </table>

            @if ($unit->foto_awal)
                <div style="margin-top: 16px;">
                    <div class="form-label">Foto Kondisi Awal</div>
                    <img src="{{ asset($unit->foto_awal) }}" alt="Foto {{ $unit->kode_aset }}" style="max-width: 100%; max-height: 220px; border-radius: 8px; border: 1px solid var(--border);">
                </div>
            @endif

            <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end;">
                <form method="POST" action="{{ route('admin.unit.destroy', $unit->id_unit) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus unit {{ $unit->kode_aset }}? Nomor urut tetap tidak akan dipakai ulang.')">Hapus Unit</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
