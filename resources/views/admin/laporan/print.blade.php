<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan {{ ucfirst($jenis) }} — SMK PGRI 2 PONOROGO</title>
    <style>
        @page { size: A4; margin: 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; margin: 0; padding: 16px; font-size: 12px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding: 10px 14px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; text-decoration: none; color: #0f172a; font-weight: 700; cursor: pointer; }
        .btn-primary { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        .kop { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .kop h1 { margin: 0; font-size: 16px; }
        .kop p { margin: 3px 0 0; font-size: 12px; color: #475569; }
        .meta { margin-bottom: 12px; font-size: 11px; color: #334155; display: flex; justify-content: space-between; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; }
        .text-right { text-align: right; }
        .sign { display: flex; justify-content: flex-end; margin-top: 24px; }
        .sign-box { text-align: center; width: 200px; font-size: 12px; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <strong>Pratinjau Cetak Laporan {{ $jenis === 'inventaris' ? 'Inventaris Alat' : 'Peminjaman & Denda' }}</strong>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.laporan.index', request()->query()) }}" class="btn">Kembali</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print / Simpan PDF</button>
        </div>
    </div>

    <div class="kop">
        <h1>SMK PGRI 2 PONOROGO — LABORATORIUM RPL</h1>
        <p>{{ $jenis === 'inventaris' ? 'LAPORAN INVENTARIS ALAT & ASET' : 'LAPORAN PEMINJAMAN, PENGEMBALIAN & DENDA ALAT' }}</p>
    </div>

    <div class="meta">
        <span>
            @if ($jenis === 'peminjaman')
                Periode: {{ $dari ? \Carbon\Carbon::parse($dari)->format('d/m/Y') : 'Awal' }} s/d {{ $sampai ? \Carbon\Carbon::parse($sampai)->format('d/m/Y') : 'Sekarang' }}
                · Status: {{ $status ? ucfirst($status) : 'Semua' }}
            @else
                Sumber: VIEW v_inventaris_alat
            @endif
        </span>
        <span>Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->nama_lengkap }}</span>
    </div>

    @if ($jenis === 'inventaris')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Alat</th>
                    <th>Kategori</th>
                    <th>Kondisi</th>
                    <th class="text-right">Tersedia</th>
                    <th class="text-right">Dipinjam</th>
                    <th class="text-right">Total Aset</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $i => $r)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $r->kode_alat }}</td>
                        <td>{{ $r->nama_alat }}</td>
                        <td>{{ $r->nama_kategori }}</td>
                        <td>{{ ucfirst($r->kondisi) }}</td>
                        <td class="text-right">{{ $r->stok_tersedia }}</td>
                        <td class="text-right">{{ $r->sedang_dipinjam }}</td>
                        <td class="text-right"><strong>{{ $r->total_aset }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right">TOTAL</th>
                    <th class="text-right">{{ $rows->sum('stok_tersedia') }}</th>
                    <th class="text-right">{{ $rows->sum('sedang_dipinjam') }}</th>
                    <th class="text-right">{{ $rows->sum('total_aset') }}</th>
                </tr>
            </tfoot>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Qty</th>
                    <th>Tgl Pinjam</th>
                    <th>Rencana</th>
                    <th>Tgl Kembali</th>
                    <th>Status</th>
                    <th class="text-right">Denda</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $i => $r)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>#{{ $r->id_peminjaman }}</td>
                        <td>{{ $r->nama_peminjam }}</td>
                        <td>{{ $r->nama_alat }}</td>
                        <td>{{ $r->jumlah }}</td>
                        <td>{{ \Carbon\Carbon::parse($r->tgl_pinjam)->format('d/m/Y') }}</td>
                        <td>{{ \Carbon\Carbon::parse($r->tgl_kembali_rencana)->format('d/m/Y') }}</td>
                        <td>{{ $r->tgl_kembali ? \Carbon\Carbon::parse($r->tgl_kembali)->format('d/m/Y') : '-' }}</td>
                        <td>{{ ucfirst($r->status) }}</td>
                        <td class="text-right">Rp {{ number_format((float) $r->denda, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="9" class="text-right">TOTAL DENDA</th>
                    <th class="text-right">Rp {{ number_format((float) $rows->sum('denda'), 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="sign">
        <div class="sign-box">
            Ponorogo, {{ now()->format('d/m/Y') }}<br>
            Administrator Lab,<br><br><br><br>
            <strong>{{ auth()->user()->nama_lengkap }}</strong>
        </div>
    </div>
</body>
</html>
