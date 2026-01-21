<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manifest Export - {{ $export->code }}</title>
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
        
        /* PERUBAHAN UI 1: WARNA HIJAU UNTUK LOGISTIK */
        .company-name {
            font-size: 18pt;
            font-weight: bold;
            color: #059669; /* HIJAU EMERALD (Beda dengan Nota Biru) */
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
            background-color: #f0fdf4; /* Background Hijau Tipis biar beda */
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #bbf7d0;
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
            background-color: #059669; /* Header Tabel Hijau */
            color: white; /* Teks Putih */
            padding: 8px;
            text-align: left;
            font-size: 9pt;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
        .items-table .num-col { text-align: right; }
        .items-table .center-col { text-align: center; }
        
        /* GRAND TOTAL SECTION */
        .total-section { width: 100%; margin-top: 10px; }
        .total-table {
            width: 50%; /* Lebih lebar dikit */
            float: right;
            border-collapse: collapse;
        }
        .total-row td {
            padding: 8px;
            font-size: 11pt;
            font-weight: bold;
            border-top: 2px solid #059669; /* Garis Hijau */
        }

        /* FOOTER */
        .footer {
            width: 100%;
            margin-top: 50px;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 33%; /* Bagi 3 kolom */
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

        /* HELPER */
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .text-sm { font-size: 8pt; color: #666; }
    </style>
</head>
<body>

    <div class="header">
        <table class="header-table">
            <tr>
                <td width="60%">
                    <div class="company-name">Fish Log System</div>
                    <div class="company-sub">
                        Jl. Pelabuhan Perikanan No. 123<br>
                        Banyuwangi, Jawa Timur - Indonesia
                    </div>
                </td>
                <td width="40%" valign="bottom">
                    <div class="invoice-title">PACKING LIST</div>
                    <div class="text-right" style="margin-top: 5px; font-size: 10pt; color: #059669;">
                        <strong>CODE: {{ $export->code }}</strong>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="info-box">
        <table class="info-table">
            <tr>
                <td width="55%" valign="top">
                    <span style="font-size: 9pt; color: #555;">TUJUAN EKSPOR / CONSIGNEE:</span><br>
                    <strong style="font-size: 14pt; text-transform: uppercase;">{{ $export->destination }}</strong>
                </td>
                <td width="45%" valign="top">
                    <table width="100%">
                        <tr>
                            <td class="info-label">Tanggal Ekspor</td>
                            <td>: {{ \Carbon\Carbon::parse($export->date)->translatedFormat('d F Y') }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Status Dokumen</td>
                            <td>: {{ ucfirst($export->status) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th width="5%" class="center-col">No</th>
                <th width="35%">Description of Goods</th>
                <th width="15%" class="center-col">Size</th>
                <th width="25%">Origin (Traceability)</th>
                <th width="10%" class="num-col">Pcs</th>
                <th width="10%" class="num-col">Net Weight</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $totalWeight = 0; 
                $totalPcs = 0; 
            @endphp
            
            @foreach($export->items as $index => $item)
            @php
                $totalWeight += $item->netto;
                $totalPcs += $item->pcs ?? 0;
            @endphp
            <tr>
                <td class="center-col">{{ $index + 1 }}</td>
                <td>
                    <strong>{{ $item->product->name ?? '-' }}</strong>
                </td>
                <td class="center-col">
                    <span style="background: #f3f4f6; padding: 2px 4px; border-radius: 3px; font-size: 9pt;">
                        {{ $item->size }}
                    </span>
                </td>
                <td style="font-size: 9pt; color: #444;">
                    {{ $item->invoice->customer_name ?? 'N/A' }} 
                    <br><span style="font-size: 7pt; color: #888;">Ref: {{ $item->invoice->invoice_number ?? '-' }}</span>
                </td>
                <td class="num-col">{{ $item->pcs ?? '-' }}</td>
                <td class="num-col font-bold">{{ number_format($item->netto, 2, ',', '.') }} Kg</td>
            </tr>
            @endforeach
        </tbody>
        
        <tfoot>
            <tr style="background-color: #ecfdf5; font-weight: bold; color: #065f46;">
                <td colspan="4" class="text-right" style="padding-right: 15px;">TOTAL SHIPMENT :</td>
                <td class="num-col">{{ $totalPcs }} Ekor</td>
                <td class="num-col">{{ number_format($totalWeight, 2, ',', '.') }} Kg</td>
            </tr>
        </tfoot>
    </table>

    <div class="total-section">
        <table class="total-table">
            <tr class="total-row">
                <td width="60%">TOTAL BERAT BERSIH</td>
                <td width="40%" class="text-right" style="color: #059669; font-size: 14pt;">
                    {{ number_format($totalWeight, 2, ',', '.') }} Kg
                </td>
            </tr>
        </table>
        <div style="clear: both;"></div>
    </div>

    <div class="footer">
        <table width="100%">
            <tr>
                <td class="signature-box">
                    Prepared By,<br>
                    (Bag. Gudang)
                    <div class="signature-line"></div>
                </td>
                <td class="signature-box">
                    Approved By,<br>
                    (Manager Operasional)
                    <div class="signature-line"></div>
                </td>
                <td class="signature-box">
                    Transport / Driver,<br>
                    (Expedisi)
                    <div class="signature-line"></div>
                </td>
            </tr>
        </table>
        
        <div class="text-right text-sm" style="margin-top: 30px; border-top: 1px dashed #ccc; padding-top: 5px;">
            <i>Logistics Manifest generated by Fish Log System | Printed: {{ date('d/m/Y H:i') }} WIB</i>
        </div>
    </div>

</body>
</html>