@extends('layouts.admin')

@section('title', 'Unit Fisik & Label QR')
@section('page_title', 'Manajemen Unit Fisik & Label QR')

@section('content')
<div class="page-header">
    <div>
        <h2>Daftar Unit Fisik &amp; Pelabelan Aset</h2>
        <p>Format kode aset <span class="mono">PREFIX-0001</span> tidak memuat ruangan/tahun dan nomor urut tidak pernah dipakai ulang.</p>
    </div>
    <div class="actions-inline">
        <form method="POST" action="{{ route('admin.unit.sync-stock') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-outline" onclick="return confirm('Sinkronkan stok tabel alat dengan jumlah unit berstatus tersedia (untuk model yang sudah memiliki unit)?')">
                <x-icon name="refresh-cw" size="15" />
                <span>Sinkronkan Stok Model</span>
            </button>
        </form>
        <a href="{{ route('admin.unit.pdf') }}" target="_blank" class="btn btn-outline">
            <x-icon name="file-text" size="15" />
            <span>PDF Semua Label</span>
        </a>
        <a href="{{ route('admin.unit.print') }}" target="_blank" class="btn btn-outline">
            <x-icon name="printer" size="15" />
            <span>Print Semua Label</span>
        </a>
        <a href="{{ route('admin.unit.create') }}" class="btn btn-primary">+ Daftarkan Unit Baru</a>
    </div>
</div>

@if (session('new_unit_ids'))
    <div class="alert alert-success" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
            <strong>Stiker siap dicetak!</strong> {{ count(session('new_unit_ids')) }} unit baru sudah memiliki kode aset QR masing-masing yang berbeda.
        </div>
        <div class="actions-inline">
            <a href="{{ route('admin.unit.pdf', ['ids' => session('new_unit_ids')]) }}" target="_blank" class="btn btn-sm btn-primary">
                <x-icon name="file-text" size="14" />
                <span>Download PDF Stiker Baru</span>
            </a>
            <a href="{{ route('admin.unit.print', ['ids' => session('new_unit_ids')]) }}" target="_blank" class="btn btn-sm btn-outline">
                <x-icon name="printer" size="14" />
                <span>Print Langsung</span>
            </a>
        </div>
    </div>
@endif

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Total Unit Terdaftar</span>
        <div class="stat-value">{{ (int) ($summary->total_unit ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Label Terverifikasi Scan</span>
        <div class="stat-value" style="color: var(--success);">{{ (int) ($summary->terverifikasi ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Belum Diverifikasi</span>
        <div class="stat-value" style="color: var(--warning);">{{ (int) ($summary->belum_verifikasi ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Status Hilang</span>
        <div class="stat-value" style="color: var(--danger);">{{ (int) ($summary->unit_hilang ?? 0) }}</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Verifikasi Cepat Scan Label (Setelah Ditempel)</h3>
            <p class="card-subtitle">Arahkan scanner QR/barcode atau ketik kode aset (mis. <span class="mono">LPT-0001</span>) lalu tekan Enter.</p>
        </div>
        <form method="POST" action="{{ route('admin.unit.scan-verify') }}" class="actions-inline">
            @csrf
            <input type="text" name="kode_aset" class="form-control" style="width: 220px;" placeholder="Scan / Ketik Kode Aset..." required>
            <button type="submit" class="btn btn-success">Verifikasi Label</button>
        </form>
    </div>

    <form method="GET" action="{{ route('admin.unit.index') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Kode aset, serial, meja, barcode pabrik...">
        <select name="id_alat" class="form-control">
            <option value="">Semua Model Alat</option>
            @foreach ($alatModels as $m)
                <option value="{{ $m->id_alat }}" @selected((string) $alatId === (string) $m->id_alat)>
                    {{ $m->kode_alat }} — {{ $m->nama_alat }}
                </option>
            @endforeach
        </select>
        <input type="text" name="kode_kelompok" value="{{ $kelompok }}" class="form-control" placeholder="Kelompok / Meja (RPL1-M07)" style="min-width:150px;">
        <select name="status_unit" class="form-control">
            <option value="">Semua Status</option>
            @foreach (['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'perawatan' => 'Perawatan', 'hilang' => 'Hilang', 'afkir' => 'Afkir'] as $val => $lbl)
                <option value="{{ $val }}" @selected($statusUnit === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        <select name="verified" class="form-control">
            <option value="">Semua Verifikasi</option>
            <option value="1" @selected($verified === '1')>Terverifikasi</option>
            <option value="0" @selected($verified === '0')>Belum Scan</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        @if ($search !== '' || $alatId || $kelompok !== '' || $statusUnit || ($verified !== null && $verified !== ''))
            <a href="{{ route('admin.unit.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    <form method="GET" action="{{ route('admin.unit.print') }}" target="_blank" id="batchPrintForm">
        <div style="padding: 10px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; background: #fff;">
            <div class="actions-inline">
                <label style="font-size:12px;font-weight:600;">
                    <input type="checkbox" onclick="document.querySelectorAll('.unit-check').forEach(c => c.checked = this.checked)"> Pilih Semua di Halaman
                </label>
                <select name="ukuran" class="form-control" style="padding:4px 8px;width:auto;">
                    <option value="">Ukuran Otomatis (Sesuai Jenis)</option>
                    <option value="50x25">50 × 25 mm (PC / Monitor / Laptop)</option>
                    <option value="30x15">30 × 15 mm (Perangkat Kecil)</option>
                    <option value="20x50">20 × 50 mm (Label Bendera Kabel)</option>
                </select>
                <button type="submit" class="btn btn-sm btn-outline">
                    <x-icon name="printer" size="14" />
                    <span>Print Terpilih</span>
                </button>
                <button type="submit" formaction="{{ route('admin.unit.pdf') }}" class="btn btn-sm btn-primary">
                    <x-icon name="file-text" size="14" />
                    <span>Download PDF Terpilih</span>
                </button>
            </div>
            <span class="text-muted" style="font-size:12px;">Bahan stiker disarankan: Polyester/Vinyl laminasi</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:36px;"></th>
                        <th>Kode Aset</th>
                        <th>Model Alat &amp; Kategori</th>
                        <th>Nomor Seri</th>
                        <th>Lokasi / Kelompok</th>
                        <th>Status &amp; Kondisi</th>
                        <th>Verifikasi Label</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $u)
                        @php
                            $statusBadge = match($u->status_unit) {
                                'tersedia' => 'badge-success',
                                'dipinjam' => 'badge-info',
                                'perawatan' => 'badge-warning',
                                'hilang' => 'badge-danger',
                                default => 'badge-neutral',
                            };
                            $kondisiBadge = match($u->kondisi) {
                                'baik' => 'badge-success',
                                'rusak ringan' => 'badge-warning',
                                default => 'badge-danger',
                            };
                        @endphp
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $u->id_unit }}" class="unit-check">
                            </td>
                            <td>
                                <a href="{{ route('admin.unit.show', $u->id_unit) }}" class="mono" style="font-weight:700;color:var(--primary);">
                                    {{ $u->kode_aset }}
                                </a>
                                @if ($u->tahun_perolehan)
                                    <br><span class="text-muted" style="font-size:11px;">Thn {{ $u->tahun_perolehan }}</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <span style="width:4px;height:28px;border-radius:3px;background:{{ $u->alat->kategori->warna_label ?? '#2563eb' }};display:inline-block;flex-shrink:0;"></span>
                                    <div>
                                        <strong>{{ $u->alat->nama_alat }}</strong><br>
                                        <span class="text-muted" style="font-size:11px;">{{ $u->alat->kategori->nama_kategori }} · Pabrik: <span class="mono">{{ $u->alat->barcode ?? '-' }}</span></span>
                                    </div>
                                </div>
                            </td>
                            <td class="mono">{{ $u->nomor_seri ?: '-' }}</td>
                            <td>
                                <strong>{{ $u->lokasi ?: '-' }}</strong><br>
                                <span class="text-muted mono" style="font-size:11px;">{{ $u->kode_kelompok ? 'Kelompok: ' . $u->kode_kelompok : 'Tanpa kelompok' }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $statusBadge }}">{{ ucfirst($u->status_unit) }}</span>
                                <span class="badge {{ $kondisiBadge }}">{{ ucfirst($u->kondisi) }}</span>
                            </td>
                            <td>
                                @if ($u->label_terverifikasi)
                                    <span class="badge badge-success">Terbaca</span><br>
                                    <span class="text-muted" style="font-size:11px;">{{ $u->verified_at?->format('d/m H:i') }}</span>
                                @else
                                    <span class="badge badge-warning">Belum Scan</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="actions-inline" style="justify-content:flex-end;">
                                    <a href="{{ route('admin.unit.show', $u->id_unit) }}" class="btn btn-sm btn-outline">Detail &amp; QR</a>
                                    <a href="{{ route('admin.unit.print', ['ids' => [$u->id_unit]]) }}" target="_blank" class="btn btn-sm btn-outline">Cetak</a>
                                    <a href="{{ route('admin.unit.edit', $u->id_unit) }}" class="btn btn-sm btn-outline">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state">Belum ada unit fisik terdaftar. Klik <strong>+ Daftarkan Unit Baru</strong> untuk mulai membuat kode aset &amp; label QR.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    {{ $units->links('admin.partials.pagination') }}
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Referensi Prefix Kode Aset &amp; Aturan Penempatan Label</h3>
            <p class="card-subtitle">Nomor urut terakhir (<span class="mono">last_number</span>) bersifat permanen dan tidak dipakai ulang saat unit dihapus.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Prefix</th>
                    <th>Jenis Perangkat</th>
                    <th>Ukuran Label</th>
                    <th>Aturan Penempatan Stiker</th>
                    <th>Nomor Urut Terakhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($prefixes as $p)
                    <tr>
                        <td><span class="badge badge-primary mono">{{ $p->prefix }}</span></td>
                        <td><strong>{{ $p->nama_jenis }}</strong></td>
                        <td class="mono">{{ $p->ukuran_label }} mm</td>
                        <td class="text-muted">{{ $p->penempatan_label }}</td>
                        <td class="mono">{{ sprintf('%s-%04d', $p->prefix, $p->last_number) }} ({{ $p->last_number }})</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
