@extends('layouts.admin')

@section('title', 'Nota Pengembalian #' . $peminjaman->id_peminjaman)
@section('page_title', 'Nota Pengembalian')

@section('content')
@php
    $nomorNota = 'NOTA-KMB-' . str_pad((string) $pengembalian->id_pengembalian, 4, '0', STR_PAD_LEFT);
    $terlambat = (int) $pengembalian->hari_terlambat;
    $denda = (float) $pengembalian->denda;
    $adaDenda = $terlambat > 0 || $denda > 0;
@endphp

<div class="page-header no-print">
    <div>
        <h2>Nota Pengembalian {{ $nomorNota }}</h2>
        <p>Tampilan ringkas siap cetak untuk Peminjaman #{{ $peminjaman->id_peminjaman }}.</p>
    </div>
    <div class="actions-inline">
        <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline">
            <x-icon name="arrow-left" size="15" />
            <span>Kembali</span>
        </a>
        @if (auth()->user()->isPetugas())
            <a href="{{ route('petugas.dashboard') }}" class="btn btn-outline">Dashboard</a>
        @endif
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <x-icon name="printer" size="15" />
            <span>Cetak Nota</span>
        </button>
    </div>
</div>

<div class="card nota-card">
    <div class="nota-head">
        <div class="nota-school">SMK PGRI 2 PONOROGO</div>
        <div class="nota-sub">Lab RPL · Nota Pengembalian Alat</div>
        <div class="nota-id mono">{{ $nomorNota }} (#{{ $peminjaman->id_peminjaman }})</div>
    </div>

    <div class="nota-sep"></div>

    <div class="nota-rows">
        <div class="nota-row">
            <span>Peminjam</span>
            <strong>{{ $peminjaman->peminjam->nama_lengkap }}</strong>
        </div>
        <div class="nota-row">
            <span>Petugas</span>
            <strong>{{ $pengembalian->petugas?->nama_lengkap ?: '-' }}</strong>
        </div>
        <div class="nota-row">
            <span>Alat</span>
            <strong>{{ $peminjaman->alat->nama_alat }} ({{ $peminjaman->jumlah }} unit)</strong>
        </div>
        @if ($peminjaman->peminjamanUnits->isNotEmpty())
            <div class="nota-row">
                <span>Kode Unit</span>
                <strong class="mono">{{ $peminjaman->peminjamanUnits->pluck('unit.kode_aset')->implode(', ') }}</strong>
            </div>
        @endif
        <div class="nota-row">
            <span>Tgl Pinjam</span>
            <span>{{ $peminjaman->tgl_pinjam->format('d/m/Y') }}</span>
        </div>
        <div class="nota-row">
            <span>Batas Kembali</span>
            <span>{{ $peminjaman->tgl_kembali_rencana->format('d/m/Y') }}</span>
        </div>
        <div class="nota-row">
            <span>Tgl Kembali</span>
            <strong>{{ $pengembalian->tgl_kembali->format('d/m/Y') }}</strong>
        </div>
        <div class="nota-row">
            <span>Kondisi</span>
            <strong>{{ ucfirst($pengembalian->kondisi_kembali) }}</strong>
        </div>
    </div>

    <div class="nota-sep"></div>

    @if ($adaDenda)
        <div class="nota-fine nota-fine-late">
            <div class="nota-row">
                <span>Status</span>
                <strong>TERLAMBAT ({{ $terlambat }} hari)</strong>
            </div>
            <div class="nota-row">
                <span>Hitungan</span>
                <span>{{ $terlambat }} hr &times; {{ $peminjaman->jumlah }} &times; Rp 2.000</span>
            </div>
            <div class="nota-row nota-total">
                <span>Total Denda</span>
                <strong>Rp {{ number_format($denda, 0, ',', '.') }}</strong>
            </div>
        </div>
    @else
        <div class="nota-fine nota-fine-ok">
            <div class="nota-row">
                <span>Status</span>
                <strong>TEPAT WAKTU</strong>
            </div>
            <div class="nota-row nota-total">
                <span>Total Denda</span>
                <strong>Rp 0</strong>
            </div>
        </div>
    @endif

    @if ($pengembalian->catatan || $peminjaman->catatan)
        <div class="nota-sep"></div>
        <div class="nota-note">
            Catatan: {{ $pengembalian->catatan ?: $peminjaman->catatan }}
        </div>
    @endif

    <div class="nota-sep"></div>
    <div class="nota-foot">
        Dicetak {{ now()->format('d/m/Y H:i') }} · Simpan sebagai bukti pengembalian
    </div>
</div>
@endsection

@push('scripts')
<style>
.nota-card {
    max-width: 380px;
    margin: 0 auto;
    padding: 18px 18px 14px;
    font-size: 13px;
    line-height: 1.45;
}
.nota-head {
    text-align: center;
}
.nota-school {
    font-weight: 800;
    font-size: 14px;
    letter-spacing: 0.03em;
}
.nota-sub {
    font-size: 12px;
    color: var(--text-muted);
}
.nota-id {
    margin-top: 4px;
    font-size: 12px;
    font-weight: 700;
}
.nota-sep {
    border-top: 1px dashed var(--border-strong);
    margin: 10px 0;
}
.nota-rows {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.nota-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 12px;
}
.nota-row span:first-child {
    color: var(--text-muted);
    flex-shrink: 0;
}
.nota-row strong,
.nota-row span:last-child {
    text-align: right;
    word-break: break-word;
}
.nota-fine {
    border-radius: 8px;
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.nota-fine-late {
    background: var(--danger-soft);
    color: #991b1b;
}
.nota-fine-late .nota-row span:first-child {
    color: #991b1b;
}
.nota-fine-ok {
    background: var(--success-soft);
    color: #065f46;
}
.nota-fine-ok .nota-row span:first-child {
    color: #065f46;
}
.nota-total {
    font-size: 14px;
    padding-top: 3px;
    border-top: 1px dashed currentColor;
}
.nota-note {
    font-size: 12px;
    color: var(--text-muted);
}
.nota-foot {
    text-align: center;
    font-size: 11px;
    color: var(--text-muted);
}

@media print {
    @page {
        margin: 4mm;
    }
    .sidebar, .topbar, .no-print, .alert {
        display: none !important;
    }
    .main-wrapper {
        margin-left: 0 !important;
    }
    .content {
        padding: 0 !important;
    }
    body {
        background: #fff !important;
    }
    .nota-card {
        width: 100% !important;
        max-width: 76mm !important;
        border: none !important;
        box-shadow: none !important;
        padding: 2mm !important;
        font-size: 11px !important;
    }
    .nota-fine {
        border: 1px solid #cbd5e1;
    }
}
</style>
@endpush
