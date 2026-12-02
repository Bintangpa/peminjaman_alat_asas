@extends('layouts.admin')

@section('title', 'Katalog Alat')
@section('page_title', 'Katalog & Pengajuan Peminjaman Alat')

@section('content')
<div class="page-header">
    <div>
        <h2>Daftar Alat Laboratorium</h2>
        <p>Pilih alat yang ingin dipinjam. Kuota peminjaman aktif Anda saat ini: <strong>{{ $pinjamAktif }} / 3</strong>.</p>
    </div>
    <a href="{{ route('peminjam.peminjaman.index') }}" class="btn btn-outline">Riwayat Peminjaman Saya</a>
</div>

@if ($pinjamAktif >= 3)
    <div class="alert alert-warning">
        Kuota peminjaman aktif Anda sudah penuh (<strong>3 / 3</strong>). Anda tetap dapat melihat katalog, namun pengajuan baru akan ditolak hingga ada peminjaman yang dikembalikan.
    </div>
@endif

<div class="card">
    <form method="GET" action="{{ route('peminjam.katalog.index') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, kode alat, kategori...">
        <select name="kategori" class="form-control">
            <option value="">Semua Kategori</option>
            @foreach ($kategoris as $kat)
                <option value="{{ $kat->id_kategori }}" @selected((string) $kategoriId === (string) $kat->id_kategori)>
                    {{ $kat->nama_kategori }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Cari</button>
        @if ($search !== '' || $kategoriId)
            <a href="{{ route('peminjam.katalog.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Alat &amp; Kategori</th>
                    <th>Stok Tersedia</th>
                    <th>Kondisi</th>
                    <th>Keterangan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alatList as $item)
                    @php
                        $bisaPinjam = $item->stok_tersedia > 0 && $item->kondisi !== 'rusak berat' && $pinjamAktif < 3;
                        $kondisiBadge = match($item->kondisi) {
                            'baik' => 'badge-success',
                            'rusak ringan' => 'badge-warning',
                            default => 'badge-danger',
                        };
                    @endphp
                    <tr>
                        <td class="mono"><strong>{{ $item->kode_alat }}</strong></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span style="width:4px;height:28px;border-radius:3px;background:{{ $item->warna_label ?? '#2563eb' }};display:inline-block;"></span>
                                <div>
                                    <strong>{{ $item->nama_alat }}</strong><br>
                                    <span class="text-muted">{{ $item->nama_kategori }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $item->stok_tersedia > 0 ? 'badge-success' : 'badge-danger' }}">
                                {{ $item->stok_tersedia }} unit
                            </span>
                        </td>
                        <td><span class="badge {{ $kondisiBadge }}">{{ ucfirst($item->kondisi) }}</span></td>
                        <td class="text-muted">{{ $item->keterangan ?: '-' }}</td>
                        <td class="text-right">
                            @if ($bisaPinjam)
                                <button
                                    type="button"
                                    class="btn btn-sm btn-primary"
                                    onclick="openAjukanModal({{ $item->id_alat }}, '{{ addslashes($item->nama_alat) }}', {{ $item->stok_tersedia }})"
                                >
                                    Ajukan Pinjam
                                </button>
                            @elseif ($item->stok_tersedia <= 0)
                                <span class="text-muted">Stok Habis</span>
                            @elseif ($item->kondisi === 'rusak berat')
                                <span class="text-muted">Tidak Layak</span>
                            @else
                                <span class="text-muted">Kuota Penuh</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-state">Tidak ada alat ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $alatList->links('admin.partials.pagination') }}
</div>

{{-- Modal Pengajuan Peminjaman --}}
<div class="modal-backdrop" id="ajukanModal">
    <div class="modal-box">
        <div class="card-header">
            <h3 class="card-title">Ajukan Peminjaman Alat</h3>
            <button type="button" class="btn btn-sm btn-outline" onclick="closeAjukanModal()" aria-label="Tutup"><x-icon name="x" size="15" /></button>
        </div>
        <form method="POST" action="{{ route('peminjam.peminjaman.store') }}">
            @csrf
            <input type="hidden" name="id_alat" id="ajukanIdAlat">
            <div class="card-body">
                <p id="ajukanInfo" class="text-muted" style="margin-top:0;"></p>
                <div class="form-group">
                    <label class="form-label" for="ajukanJumlah">Jumlah Pinjam *</label>
                    <input type="number" id="ajukanJumlah" name="jumlah" class="form-control" min="1" value="1" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="ajukanTglPinjam">Tanggal Pinjam *</label>
                        <input type="date" id="ajukanTglPinjam" name="tgl_pinjam" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="ajukanTglKembali">Rencana Kembali *</label>
                        <input type="date" id="ajukanTglKembali" name="tgl_kembali_rencana" class="form-control" value="{{ now()->addDays(2)->toDateString() }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ajukanCatatan">Keperluan / Catatan</label>
                    <input type="text" id="ajukanCatatan" name="catatan" class="form-control" maxlength="255" placeholder="Contoh: Praktikum jaringan kelas XII RPL">
                </div>
                <div class="actions-inline">
                    <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                    <button type="button" class="btn btn-outline" onclick="closeAjukanModal()">Batal</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAjukanModal(idAlat, namaAlat, maxStok) {
        document.getElementById('ajukanIdAlat').value = idAlat;
        document.getElementById('ajukanInfo').textContent = namaAlat + ' (Stok tersedia: ' + maxStok + ' unit)';
        const jumlahEl = document.getElementById('ajukanJumlah');
        jumlahEl.max = maxStok;
        jumlahEl.value = 1;
        document.getElementById('ajukanModal').classList.add('open');
    }

    function closeAjukanModal() {
        document.getElementById('ajukanModal').classList.remove('open');
    }
</script>
@endpush
