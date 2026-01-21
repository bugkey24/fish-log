<?php

namespace App\Filament\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Model;
use App\Models\InvoiceItem;
use Filament\Tables\Grouping\Group; // Penting untuk tampilan grouping

class ExportVwStats extends BaseWidget
{
    protected static ?int $sort = 2;
    public ?Model $record = null; // Menerima data jika berada di halaman Edit Export

    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'MANIFEST / DAFTAR ISI KONTAINER';

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                // LOGIKA QUERY:
                // 1. Ambil item secara detail (bukan group by SQL)
                $query = InvoiceItem::query()
                    ->with(['product', 'invoice']);

                // 2. Cek Konteks Halaman
                if ($this->record) {
                    // Jika di Halaman EDIT EXPORT: Tampilkan hanya item milik export ini
                    $query->where('export_id', $this->record->id);
                } else {
                    // Jika di DASHBOARD UTAMA:
                    // Tampilkan item yang SUDAH masuk export (Draft/Closed) saja
                    // Agar tidak mencampur dengan stok gudang
                    $query->whereNotNull('export_id');
                }

                return $query;
            })
            ->groups([
                // FITUR GROUPING (Ini yang membuat tampilan rapi seperti Laporan)
                Group::make('product.name')
                    ->label('Jenis Ikan')
                    ->collapsible(),

                Group::make('size')
                    ->label('Size'),
            ])
            ->defaultGroup('product.name') // Default terkelompok per Produk
            ->columns([
                // KOLOM 1: TANGGAL (Asal Usul)
                Tables\Columns\TextColumn::make('invoice.date')
                    ->label('Tgl Masuk')
                    ->date('d M Y')
                    ->sortable(),

                // KOLOM 2: SUPPLIER (Traceability)
                Tables\Columns\TextColumn::make('invoice.customer_name')
                    ->label('Asal Supplier')
                    ->description(fn($record) => 'Nota: ' . $record->invoice->invoice_number)
                    ->sortable(),

                // KOLOM 3: SIZE
                Tables\Columns\TextColumn::make('size')
                    ->label('Size')
                    ->badge()
                    ->color('info'),

                // KOLOM 4: BERAT (Angka Utama)
                Tables\Columns\TextColumn::make('netto')
                    ->label('Berat (Kg)')
                    ->numeric(2)
                    ->weight('bold')
                    // Fitur Total per Kelompok
                    ->summarize(
                        Tables\Columns\Summarizers\Sum::make()->label('Total')
                    ),

                // KOLOM 5: INFO EKSPO (Hanya berguna jika dilihat di Dashboard)
                Tables\Columns\TextColumn::make('export.code')
                    ->label('Kode Export')
                    ->badge()
                    ->color('success')
                    ->visible(fn() => !$this->record), // Sembunyikan jika sedang di halaman Edit Export (karena sudah pasti kode itu)
            ]);
    }
}
