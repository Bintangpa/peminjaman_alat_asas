<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label QR Aset — SMK PGRI 2 PONOROGO</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 16px;
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #fff;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            color: #0f172a;
        }
        .btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
        }
        .sheet {
            display: flex;
            flex-wrap: wrap;
            gap: 6mm;
            align-items: flex-start;
        }
        .sticker {
            background: #ffffff;
            border: 0.4mm solid #0f172a;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            page-break-inside: avoid;
        }
        /* Ukuran 50 x 25 mm: PC, Monitor, Laptop, Router, Switch, Proyektor */
        .size-50x25 {
            width: 50mm;
            height: 25mm;
        }
        .size-50x25 .st-head {
            font-size: 5.5pt;
            font-weight: 800;
            padding: 1.2mm 2mm 0.8mm;
            border-bottom: 0.25mm solid #cbd5e1;
            letter-spacing: 0.04em;
        }
        .size-50x25 .st-body {
            display: flex;
            align-items: center;
            gap: 2mm;
            padding: 1mm 2mm;
            flex: 1;
        }
        .size-50x25 .st-qr {
            width: 15mm;
            height: 15mm;
            flex-shrink: 0;
        }
        .size-50x25 .st-code {
            font-family: monospace;
            font-size: 9.5pt;
            font-weight: 800;
            line-height: 1.05;
        }
        .size-50x25 .st-meta {
            font-size: 5.8pt;
            line-height: 1.2;
            color: #1e293b;
            margin-top: 0.6mm;
        }
        .size-50x25 .st-strip {
            height: 2.2mm;
        }

        /* Ukuran 30 x 15 mm: Keyboard, Mouse, Multimeter, Tools */
        .size-30x15 {
            width: 30mm;
            height: 15mm;
        }
        .size-30x15 .st-head {
            font-size: 4pt;
            font-weight: 800;
            padding: 0.6mm 1.2mm 0.3mm;
            border-bottom: 0.2mm solid #cbd5e1;
        }
        .size-30x15 .st-body {
            display: flex;
            align-items: center;
            gap: 1.2mm;
            padding: 0.5mm 1.2mm;
            flex: 1;
        }
        .size-30x15 .st-qr {
            width: 9.5mm;
            height: 9.5mm;
            flex-shrink: 0;
        }
        .size-30x15 .st-code {
            font-family: monospace;
            font-size: 6.8pt;
            font-weight: 800;
            line-height: 1.05;
        }
        .size-30x15 .st-meta {
            font-size: 4.3pt;
            line-height: 1.15;
            color: #334155;
        }
        .size-30x15 .st-strip {
            height: 1.4mm;
        }

        /* Ukuran 20 x 50 mm: Label bendera kabel & adaptor */
        .size-20x50 {
            width: 50mm;
            height: 20mm;
        }
        .size-20x50 .st-head {
            font-size: 5pt;
            font-weight: 800;
            padding: 0.8mm 1.8mm;
            border-bottom: 0.2mm solid #cbd5e1;
        }
        .size-20x50 .st-body {
            display: flex;
            align-items: center;
            gap: 2mm;
            padding: 0.8mm 1.8mm;
            flex: 1;
        }
        .size-20x50 .st-qr {
            width: 12mm;
            height: 12mm;
            flex-shrink: 0;
        }
        .size-20x50 .st-code {
            font-family: monospace;
            font-size: 8.5pt;
            font-weight: 800;
        }
        .size-20x50 .st-meta {
            font-size: 5.2pt;
            line-height: 1.15;
        }
        .size-20x50 .st-strip {
            height: 1.8mm;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 4mm;
            }
            .toolbar {
                display: none;
            }
            @page {
                margin: 5mm;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Cetak Label QR Inventaris ({{ $labels->count() }} stiker)</strong><br>
            <span style="font-size: 12px; color: #64748b;">Gunakan stiker polyester/vinyl berlaminasi. Aktifkan opsi "Background graphics" saat mencetak agar strip warna kategori ikut tercetak.</span>
        </div>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.unit.index') }}" class="btn">
                <x-icon name="arrow-left" size="15" />
                <span>Kembali</span>
            </a>
            <a href="{{ route('admin.unit.pdf', request()->query()) }}" target="_blank" class="btn">
                <x-icon name="file-text" size="15" />
                <span>Download PDF</span>
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <x-icon name="printer" size="15" />
                <span>Print Label</span>
            </button>
        </div>
    </div>

    @if ($labels->isEmpty())
        <p>Tidak ada unit yang dipilih untuk dicetak.</p>
    @else
        <div class="sheet">
            @foreach ($labels as $item)
                @php
                    /** @var \App\Models\AlatUnit $u */
                    $u = $item['unit'];
                @endphp
                <div class="sticker size-{{ $item['ukuran'] }}">
                    <div class="st-head">SMK PGRI 2 PONOROGO</div>
                    <div class="st-body">
                        <img src="{{ $item['qr'] }}" alt="{{ $u->kode_aset }}" class="st-qr">
                        <div style="min-width:0;">
                            <div class="st-code">{{ $u->kode_aset }}</div>
                            <div class="st-meta">
                                <strong>{{ \Illuminate\Support\Str::limit($u->alat->nama_alat, 22) }}</strong><br>
                                @if ($u->lokasi)
                                    {{ \Illuminate\Support\Str::limit($u->lokasi, 22) }}<br>
                                @endif
                                @if ($u->kode_kelompok)
                                    Meja {{ $u->kode_kelompok }}
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="st-strip" style="background: {{ $item['warna'] }};"></div>
                </div>
            @endforeach
        </div>
    @endif
</body>
</html>
