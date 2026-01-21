<?php

namespace App\Filament\Pages;

use App\Models\InvoiceItem;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Grouping\Group;
use Filament\Actions\Action;

class RecapVw extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationLabel = 'Laporan Stok & Traceability';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check'; // Ikon: Papan Jalan (Audit/Cek)
    protected static ?string $navigationGroup = 'Laporan & Monitoring';
    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.recap-vw';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                // PERBAIKAN: Hapus Manual Join. Gunakan Eloquent murni.
                // Filament akan otomatis melakukan join saat dibutuhkan (oleh Grouping/Column).
                InvoiceItem::query()
                    ->with(['product', 'invoice', 'export'])
            )
            ->groups([
                Group::make('product.name') // Filament otomatis join ke products di sini
                    ->label('Jenis Ikan')
                    ->collapsible(),

                Group::make('size')
                    ->label('Size/Ukuran')
                    ->collapsible(),
            ])
            ->defaultGroup('product.name')
            ->columns([
                Tables\Columns\TextColumn::make('invoice.date')
                    ->label('Tgl Masuk')
                    ->date('d M Y')
                    ->sortable(),

                // Sisanya sudah bahasa Indonesia, biarkan.
                Tables\Columns\TextColumn::make('invoice.customer_name')
                    ->label('Supplier')
                    ->description(fn($record) => '#Nota: ' . $record->invoice->invoice_number)
                    ->searchable()
                    ->sortable(),

                // Kolom 3: Size
                Tables\Columns\TextColumn::make('size')
                    ->label('Size')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                // Kolom 4: Berat Real
                Tables\Columns\TextColumn::make('netto')
                    ->label('Berat (Kg)')
                    ->numeric(2)
                    ->weight('bold')
                    ->summarize(
                        Tables\Columns\Summarizers\Sum::make()->label('Total')
                    ),

                // Kolom 5: Status
                Tables\Columns\TextColumn::make('export.code')
                    ->label('Status')
                    ->badge()
                    ->placeholder('GUDANG')
                    ->color(fn($state) => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn($state) => $state ? "KIRIM: $state" : 'STOK GUDANG'),
            ])
            ->filters([
                // PERBAIKAN FILTER: Gunakan 'whereHas' karena kita menghapus manual join
                Tables\Filters\Filter::make('tanggal_paking')
                    ->form([
                        DatePicker::make('from')->label('Dari Tanggal'),
                        DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn(Builder $q, $date) => $q->whereHas('invoice', fn($iq) => $iq->where('date', '>=', $date))
                            )
                            ->when(
                                $data['until'],
                                fn(Builder $q, $date) => $q->whereHas('invoice', fn($iq) => $iq->where('date', '<=', $date))
                            );
                    }),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Barang')
                    ->options([
                        'gudang' => 'Hanya Stok Gudang',
                        'terkirim' => 'Sudah Terkirim',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === 'gudang') return $query->whereNull('export_id');
                        if ($data['value'] === 'terkirim') return $query->whereNotNull('export_id');
                    }),
            ]);
    }
    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Cetak Laporan')
                ->icon('heroicon-o-printer')
                ->color('warning')
                ->form([
                    DatePicker::make('start_date')
                        ->label('Dari Tanggal')
                        ->required(),
                    DatePicker::make('end_date')
                        ->label('Sampai Tanggal')
                        ->required()
                        ->default(now()),
                ])
                // --- PERBAIKAN DI SINI ---
                // Kita inject $livewire untuk bisa kirim perintah JS ke browser
                ->action(function (array $data, Page $livewire) {

                    // 1. Generate URL-nya dulu
                    $url = route('recap.pdf', [
                        'start_date' => $data['start_date'],
                        'end_date' => $data['end_date'],
                    ]);

                    // 2. Kirim perintah JS: "Hei browser, buka URL ini di tab baru!"
                    $livewire->js("window.open('$url', '_blank');");
                }),
        ];
    }
}
