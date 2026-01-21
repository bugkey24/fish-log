<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PdfController extends Controller
{
    public function downloadInvoice($id)
    {
        // 1. Ambil data
        $invoice = Invoice::with(['invoiceItems.product'])->findOrFail($id);

        // 2. Sanitasi Nama File (Ganti '/' jadi '-')
        $safeInvoiceNumber = str_replace(['/', '\\'], '-', $invoice->invoice_number);
        $fileName = 'Nota-' . $safeInvoiceNumber . '.pdf';

        // 3. Load View
        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'));
        $pdf->setPaper('a4', 'portrait');

        // 4. GANTI 'download' MENJADI 'stream'
        // stream = Buka di browser (Preview)
        // download = Langsung unduh file
        return $pdf->stream($fileName);
    }

    public function downloadManifest($id)
    {
        // 1. Ambil data Export dengan Item-nya
        // Pastikan relasi 'items' dan 'items.product' diload
        $export = \App\Models\Export::with(['items.product', 'items.invoice'])->findOrFail($id);

        // 2. Sanitasi Nama File
        $safeCode = str_replace(['/', '\\'], '-', $export->code);
        $fileName = 'Manifest-' . $safeCode . '.pdf';

        // 3. Load View PDF (Kita buat setelah ini)
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.manifest', compact('export'));
        $pdf->setPaper('a4', 'portrait');

        // 4. Stream (Preview)
        return $pdf->stream($fileName);
    }

    public function downloadRecap(Request $request)
    {
        // 1. Ambil Inputan Tanggal (Jika ada)
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // 2. Mulai Query
        $query = \App\Models\InvoiceItem::with(['product', 'invoice', 'export'])
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id') // Join invoice untuk filter tanggal
            ->select('invoice_items.*'); // Penting! Ambil kolom item saja agar id tidak bentrok

        // 3. Terapkan Filter (Jika user mengisi form)
        if ($startDate && $endDate) {
            $query->whereBetween('invoices.date', [$startDate, $endDate]);
        }

        // 4. Urutkan dan Ambil Data
        $items = $query
            ->orderBy('products.name') // A-Z Ikan
            ->orderBy('invoice_items.size') // Urut Size
            ->orderBy('invoices.date') // Urut Tanggal Masuk
            ->get();

        // 5. Kelompokkan Data
        $groupedItems = $items->groupBy(fn($item) => $item->product->name);

        // 6. Generate PDF dengan Data & Tanggal Filter
        $fileName = 'Laporan-Stok-' . date('Ymd-Hi') . '.pdf';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.recap', compact('groupedItems', 'startDate', 'endDate'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream($fileName);
    }
}
