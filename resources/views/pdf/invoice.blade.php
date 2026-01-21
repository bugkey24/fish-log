<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Supplier - {{ $invoice->invoice_number }}</title>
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
        
        /* THEME: BLUE (FINANCE) */
        .company-name {
            font-size: 18pt;
            font-weight: bold;
            color: #1d4ed8; /* BIRU UTAMA */
            text-transform: uppercase;
        }
        .company-sub { font-size: 9pt; color: #666; }
        
        /* INFO BOX (AGAR KONSISTEN DENGAN MANIFEST/RECAP) */
        .info-box {
            width: 100%;
            margin-bottom: 20px;
            background-color: #eff6ff; /* Background Biru Sangat Muda */
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #bfdbfe; /* Border Biru Muda */
        }
        .info-table { width: 100%; }
        .info-label { font-weight: bold; width: 110px; }

        /* TABEL UTAMA */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table th {
            background-color: #1d4ed8; /* Header Biru Solid */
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
            width: 45%; 
            float: right;
            border-collapse: collapse;
        }
        .total-row td {
            padding: 8px;
            font-size: 12pt;
            font-weight: bold;
            border-top: 2px solid #1d4ed8; /* Garis Biru */
        }

        /* FOOTER */
        .footer {
            width: 100%;
            margin-top: 50px;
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
                <td width="50%">
                    <div class="company-name">Fish Log System</div>
                    <div class="company-sub">
                        Jl. Pelabuhan Perikanan No. 123<br>
                        Banyuwangi, Jawa Timur - Indonesia
                    </div>
                </td>
                <td width="50%" valign="bottom" style="text-align: right;">
                    <div style="font-size: 16pt; font-weight: bold; color: #444; letter-spacing: 1px;">
                        NOTA PEMBELIAN
                    </div>
                    <div style="margin-top: 5px; font-size: 10pt; color: #1d4ed8; font-weight: bold;">
                        NO: {{ $invoice->invoice_number }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="info-box">
        <table class="info-table">
            <tr>
                <td width="55%" valign="top">
                    <span style="font-size: 9pt; color: #555;">SUPPLIER / PENGEPUL:</span><br>
                    <strong style="font-size: 12pt; color: #1e3a8a;">
                        {{ $invoice->customer_name ?? 'Tunai / Umum' }}
                    </strong>
                </td>
                <td width="45%" valign="top">
                    <table width="100%">
                        <tr>
                            <td class="info-label">Tanggal Masuk</td>
                            <td>: {{ \Carbon\Carbon::parse($invoice->date)->translatedFormat('d F Y') }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Waktu Input</td>
                            <td>: {{ $invoice->created_at->format('H:i') }} WIB</td>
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
                <th width="30%">Jenis Ikan</th>
                <th width="10%" class="center-col">Size</th>
                <th width="10%" class="num-col">Berat</th>
                <th width="10%" class="num-col">Ekor</th>
                <th width="15%" class="num-col">Harga/Kg</th>
                <th width="20%" class="num-col">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $totalWeight = 0; 
                $totalPcs = 0; 
                $totalAmount = 0; 
            @endphp
            
            @foreach($invoice->invoiceItems as $index => $item)
            @php
                $subtotal = $item->weight * $item->price;
                $totalWeight += $item->weight;
                $totalPcs += $item->pcs;
                $totalAmount += $subtotal;
            @endphp
            <tr>
                <td class="center-col">{{ $index + 1 }}</td>
                <td>
                    <strong>{{ $item->product->name ?? '-' }}</strong>
                </td>
                <td class="center-col">
                    <span style="background: #f3f4f6; padding: 2px 4px; border-radius: 3px; font-size: 8pt;">
                        {{ $item->size }}
                    </span>
                </td>
                <td class="num-col">{{ number_format($item->weight, 2, ',', '.') }}</td>
                <td class="num-col">{{ $item->pcs }}</td>
                <td class="num-col">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="num-col font-bold" style="color: #1e3a8a;">
                    Rp {{ number_format($subtotal, 0, ',', '.') }}
                </td>
            </tr>
            @endforeach
        </tbody>
        
        <tfoot>
            <tr style="background-color: #eff6ff; font-weight: bold; color: #1e40af;">
                <td colspan="3" class="text-right" style="padding-right: 10px;">TOTAL FISIK :</td>
                <td class="num-col">{{ number_format($totalWeight, 2, ',', '.') }} Kg</td>
                <td class="num-col">{{ $totalPcs }} Ekor</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    <div class="total-section">
        <table class="total-table">
            <tr class="total-row">
                <td width="40%">GRAND TOTAL</td>
                <td width="60%" class="text-right" style="color: #1d4ed8; font-size: 16pt;">
                    Rp {{ number_format($totalAmount, 0, ',', '.') }}
                </td>
            </tr>
        </table>
        <div style="clear: both;"></div>
    </div>

    <div class="footer">
        <table width="100%">
            <tr>
                <td class="signature-box">
                    Diterima Oleh,<br>
                    (Bag. Gudang)
                    <div class="signature-line"></div>
                </td>
                <td class="signature-box">
                    Diperiksa Oleh,<br>
                    (Kasir / Admin)
                    <div class="signature-line"></div>
                </td>
                <td class="signature-box">
                    Diserahkan Oleh,<br>
                    (Supplier / Nelayan)
                    <div class="signature-line"></div>
                </td>
            </tr>
        </table>
        
        <div class="text-right text-sm" style="margin-top: 30px; border-top: 1px dashed #ccc; padding-top: 5px;">
            <i>Generated by Fish Log System | Printed: {{ date('d/m/Y H:i') }} WIB</i>
        </div>
    </div>

</body>
</html>