<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Internal</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10pt;
            margin: 0;
            padding: 0;
            color: #333;
        }

        /* HEADER */
        .header {
            width: 100%;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header-table { width: 100%; }
        
        /* UI KHUSUS RECAP: WARNA ORANYE */
        .company-name {
            font-size: 18pt;
            font-weight: bold;
            color: #d97706; /* ORANYE AUDIT */
            text-transform: uppercase;
        }
        .company-sub { font-size: 9pt; color: #666; }
        
        .invoice-title {
            font-size: 16pt;
            font-weight: bold;
            text-align: right;
            color: #444;
            letter-spacing: 1px;
        }

        /* INFO BOX */
        .info-box {
            width: 100%;
            margin-bottom: 20px;
            background-color: #fffbeb; /* Background Oranye Tipis */
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #fcd34d;
        }
        .info-table { width: 100%; }
        .info-label { font-weight: bold; width: 130px; }

        /* TABEL UTAMA */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table th {
            background-color: #d97706; /* Header Oranye */
            color: white;
            padding: 8px;
            text-align: left;
            font-size: 9pt;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #ddd;
            font-size: 9pt;
        }
        .items-table .num-col { text-align: right; }
        .items-table .center-col { text-align: center; }
        
        /* GROUP HEADER (JENIS IKAN) */
        .group-header {
            background-color: #fef3c7;
            font-weight: bold;
            color: #92400e;
        }

        /* FOOTER */
        .footer {
            width: 100%;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 33%;
            float: left;
            text-align: center;
        }
        .signature-line {
            border-bottom: 1px solid #333;
            margin-top: 60px;
            width: 80%;
            margin-left: auto;
            margin-right: auto;
        }

        /* STATUS BADGES */
        .badge-stock { color: #047857; font-weight: bold; background: #d1fae5; padding: 2px 5px; border-radius: 3px; font-size: 8pt; }
        .badge-sold { color: #b91c1c; font-style: italic; font-size: 8pt; }
    </style>
</head>
<body>

<div class="header">
        <table class="header-table">
            <tr>
                <td width="50%" valign="top">
                    <div class="company-name">Fish Log System</div>
                    <div class="company-sub">
                        Jl. Pelabuhan Perikanan No. 123<br>
                        Banyuwangi, Jawa Timur - Indonesia
                    </div>
                </td>
                
                <td width="50%" valign="bottom" style="text-align: right;">
                    
                    <div style="font-size: 16pt; font-weight: bold; color: #444; letter-spacing: 1px;">
                        LAPORAN STOK
                    </div>
                    
                    <div style="font-size: 10pt; color: #d97706; font-weight: bold; margin-top: 5px; text-transform: uppercase;">
                        INTERNAL AUDIT & TRACEABILITY
                    </div>
                    
                </td>
            </tr>
        </table>
    </div>

<div class="info-box">
        <table class="info-table">
            <tr>
                <td width="55%" valign="top">
                    <span style="font-size: 9pt; color: #555;">PERIODE LAPORAN:</span><br>
                    <strong style="font-size: 11pt;">
                        @if($startDate && $endDate)
                            {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} 
                            s/d 
                            {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                        @else
                            SEMUA DATA (KESELURUHAN)
                        @endif
                    </strong>
                </td>
                
                <td width="45%" valign="top">
                    <table width="100%">
                        <tr>
                            <td class="info-label" style="width: 110px; white-space: nowrap;">Tanggal Cetak</td>
                            <td style="white-space: nowrap;">: {{ date('d F Y, H:i') }} WIB</td>
                        </tr>
                        <tr>
                            <td class="info-label" style="width: 110px; white-space: nowrap;">Dicetak Oleh</td>
                            <td>: Admin Gudang</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th width="12%">Tgl Masuk</th>
                <th width="25%">Traceability (Supplier)</th>
                <th width="15%">No. Nota</th>
                <th width="10%" class="center-col">Size</th>
                <th width="13%" class="num-col">Berat (Kg)</th>
                <th width="25%" class="center-col">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $grandTotalWeight = 0; @endphp

            @foreach($groupedItems as $fishName => $items)
                <tr class="group-header">
                    <td colspan="6" style="padding: 8px;">JENIS IKAN: {{ $fishName }}</td>
                </tr>

                @php $subTotal = 0; @endphp
                @foreach($items as $item)
                @php 
                    $subTotal += $item->netto; 
                    $grandTotalWeight += $item->netto;
                @endphp
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->invoice->date)->format('d/m/Y') }}</td>
                    <td>{{ $item->invoice->customer_name }}</td>
                    <td style="color: #666;">{{ $item->invoice->invoice_number }}</td>
                    <td class="center-col">
                        <span style="background: #eee; padding: 2px 4px; border-radius: 3px; font-size: 8pt;">
                            {{ $item->size }}
                        </span>
                    </td>
                    <td class="num-col">{{ number_format($item->netto, 2, ',', '.') }}</td>
                    <td class="center-col">
                        @if($item->export_id)
                            <span class="badge-sold">Terkirim ({{ $item->export->code }})</span>
                        @else
                            <span class="badge-stock">STOK GUDANG</span>
                        @endif
                    </td>
                </tr>
                @endforeach
                
                <tr style="background-color: #fff7ed; font-weight: bold;">
                    <td colspan="4" class="text-right" style="color: #9a3412;">Total {{ $fishName }}:</td>
                    <td class="num-col" style="color: #9a3412;">{{ number_format($subTotal, 2, ',', '.') }}</td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
        
        <tfoot>
            <tr style="background-color: #d97706; color: white; font-weight: bold;">
                <td colspan="4" class="text-right" style="padding: 10px;">TOTAL STOK FISIK KESELURUHAN :</td>
                <td class="num-col" style="padding: 10px;">{{ number_format($grandTotalWeight, 2, ',', '.') }} Kg</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <table width="100%">
            <tr>
                <td class="signature-box">
                    Dibuat Oleh,<br>
                    (Admin Gudang)
                    <div class="signature-line"></div>
                </td>
                <td class="signature-box">
                    Diperiksa Oleh,<br>
                    (Manager Operasional)
                    <div class="signature-line"></div>
                </td>
                <td class="signature-box">
                    Mengetahui,<br>
                    (Kepala Cabang)
                    <div class="signature-line"></div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>