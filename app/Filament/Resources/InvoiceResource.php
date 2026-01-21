<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Models\Invoice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $modelLabel = 'Nota Supplier';
    protected static ?string $pluralModelLabel = 'Nota Supplier';
    protected static ?string $navigationLabel = 'Nota Supplier';
    protected static ?string $navigationIcon = 'heroicon-o-document-plus';
    protected static ?string $navigationGroup = 'Penerimaan Barang';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // --- BAGIAN 1: HEADER NOTA ---
                Forms\Components\Section::make('Informasi Nota')
                    ->schema([
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Nomor Nota')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->default(function () {
                                $prefix = 'INV/' . date('Ym') . '/';
                                $lastInvoice = Invoice::query()
                                    ->where('invoice_number', 'like', $prefix . '%')
                                    ->orderBy('id', 'desc')
                                    ->first();

                                $newNumber = $lastInvoice ? intval(substr($lastInvoice->invoice_number, -4)) + 1 : 1;
                                return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
                            })
                            ->readOnly()
                            ->helperText('Nomor dibuat otomatis oleh sistem'),

                        Forms\Components\DatePicker::make('date')
                            ->required()
                            ->default(now())
                            ->label('Tanggal Paking'),

                        Forms\Components\TextInput::make('customer_name')
                            ->label('Nama Pembeli (Opsional)'),
                    ])->columns(3),

                // --- BAGIAN 2: DAFTAR IKAN ---
                Forms\Components\Repeater::make('invoiceItems')
                    ->relationship('invoiceItems')
                    ->label('Daftar Ikan')
                    ->columns(4)
                    ->schema([
                        // BARIS 1: IDENTITAS
                        Forms\Components\Select::make('product_id')
                            ->label('Jenis Ikan')
                            ->relationship('product', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->columnSpan(3),

                        Forms\Components\Select::make('size')
                            ->label('Size / Ukuran')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->options([
                                'Under 1 Kg' => 'Under 1 Kg',
                                '1 UP' => '1 UP',
                                '2 UP' => '2 UP',
                                '3 UP' => '3 UP',
                                '4 UP' => '4 UP',
                                '5 UP' => '5 UP',
                                '10 UP' => '10 UP',
                                'Mix Size' => 'Mix Size',
                            ])
                            ->createOptionForm([
                                Forms\Components\TextInput::make('size_custom')
                                    ->label('Tambah Ukuran Baru')
                                    ->required(),
                            ])
                            ->createOptionUsing(fn(array $data) => $data['size_custom'])
                            ->placeholder('Pilih Ukuran')
                            ->columnSpan(1),

                        // BARIS 2: INPUT DATA FISIK
                        Forms\Components\TextInput::make('weight')
                            ->label('Berat (Kg)')
                            ->numeric()
                            ->suffix('Kg')
                            ->required()
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get) {
                                self::calculateItems($set, $get);
                            })
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('pcs')
                            ->label('Jml Ekor')
                            ->numeric()
                            ->suffix('Ekor')
                            ->required()
                            ->default(1)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get) {
                                self::calculateItems($set, $get);
                            })
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('price')
                            ->label('Harga Satuan')
                            ->prefix('Rp')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get) {
                                self::calculateItems($set, $get);
                            })
                            ->columnSpan(2),

                        // BARIS 3: HASIL
                        Forms\Components\TextInput::make('correction')
                            ->label('Koreksi (Avg)')
                            ->numeric()
                            ->suffix('Kg')
                            ->readOnly()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('netto')
                            ->label('Netto')
                            ->numeric()
                            ->suffix('Kg')
                            ->readOnly()
                            ->filled()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('total_price')
                            ->label('Total Rupiah')
                            ->prefix('Rp')
                            ->numeric()
                            ->readOnly()
                            ->filled()
                            ->extraInputAttributes(['style' => 'font-weight: bold; color: green;'])
                            ->columnSpan(2),
                    ])
                    ->live(onBlur: true)
                    // Trigger hitung total saat Item ditambah/hapus
                    ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get) {
                        self::calculateGrandTotal($set, $get);
                    })
                    ->itemLabel(fn(array $state): ?string => ($state['size'] ?? null) ? "Item: " . ($state['size']) : null)
                    ->collapsible()
                    ->cloneable()
                    ->columnSpanFull(),

                // --- BAGIAN 3: GRAND TOTAL (DESAIN BARU: DARK MODE FRIENDLY) ---
                Forms\Components\Section::make()
                    ->schema([
                        // 1. TOTAL BERAT
                        Forms\Components\TextInput::make('grand_total_weight')
                            ->label('Total Berat')
                            ->suffix('Kg')
                            ->readOnly()
                            ->dehydrated(false)
                            // Desain: Teks agak besar, warna Oranye (Warning) agar terlihat jelas
                            ->extraInputAttributes([
                                'class' => 'text-xl font-bold text-orange-500 text-end',
                            ])
                            ->default(0),

                        // 2. TOTAL EKOR
                        Forms\Components\TextInput::make('grand_total_pcs')
                            ->label('Total Ekor')
                            ->suffix('Ekor')
                            ->readOnly()
                            ->dehydrated(false)
                            // Desain: Teks agak besar, warna Biru (Info)
                            ->extraInputAttributes([
                                'class' => 'text-xl font-bold text-blue-500 text-end',
                            ])
                            ->default(0),

                        // 3. GRAND TOTAL RUPIAH (Highlight Utama)
                        Forms\Components\TextInput::make('grand_total_amount')
                            ->label('GRAND TOTAL RUPIAH')
                            ->prefix('Rp')
                            ->readOnly()
                            ->dehydrated(false)
                            // Desain: SANGAT BESAR, warna Hijau (Success), Tebal
                            ->extraInputAttributes([
                                'class' => 'text-3xl font-black text-success-500 text-end',
                            ])
                            ->default(0),
                    ])
                    ->columns(3),

                // Trigger Kalkulasi Awal saat Halaman Edit dibuka
                Forms\Components\Hidden::make('init_trigger')
                    ->dehydrated(false)
                    ->afterStateHydrated(function (Forms\Set $set, Forms\Get $get) {
                        self::calculateGrandTotal($set, $get);
                    }),
            ]);
    }

    // --- LOGIC PER ITEM ---
    protected static function calculateItems(Forms\Set $set, Forms\Get $get): void
    {
        $parseNumber = function ($value) {
            if (is_string($value)) {
                $value = str_replace(',', '.', $value);
            }
            return floatval($value);
        };

        $weight = $parseNumber($get('weight'));
        $pcs    = $parseNumber($get('pcs'));
        $price  = $parseNumber($get('price'));

        // Hitung baris ini
        $correction = ($pcs > 0) ? ($weight / $pcs) : 0;
        $set('correction', round($correction, 3));
        $set('netto', $weight);
        $set('total_price', $weight * $price);

        // SETELAH HITUNG ITEM, LANGSUNG HITUNG GRAND TOTAL
        self::calculateGrandTotal($set, $get);
    }

    // --- LOGIC GRAND TOTAL (SEMUA ITEM) ---
    protected static function calculateGrandTotal(Forms\Set $set, Forms\Get $get): void
    {
        // Ambil semua data dari Repeater
        $items = $get('invoiceItems');

        $sumWeight = 0;
        $sumPcs = 0;
        $sumAmount = 0;

        if (is_array($items)) {
            foreach ($items as $item) {
                // Pastikan ambil nilai dan bersihkan format
                $w = floatval(str_replace(',', '.', $item['weight'] ?? 0));
                $p = floatval(str_replace(',', '.', $item['pcs'] ?? 0));
                $pr = floatval(str_replace(',', '.', $item['total_price'] ?? 0));

                $sumWeight += $w;
                $sumPcs += $p;
                $sumAmount += $pr;
            }
        }

        // Set ke field Grand Total di bawah
        $set('grand_total_weight', number_format($sumWeight, 2, '.', ','));
        $set('grand_total_pcs', $sumPcs);
        $set('grand_total_amount', number_format($sumAmount, 0, ',', '.'));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->filters([
                // 1. FILTER RENTANG TANGGAL
                Filter::make('rentang_tanggal')
                    ->form([
                        DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal'),
                        DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['dari_tanggal'],
                                fn(Builder $query, $date) => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['sampai_tanggal'],
                                fn(Builder $query, $date) => $query->whereDate('date', '<=', $date),
                            );
                    }),

                // 2. FILTER SUPPLIER (Opsional - Agar bisa klik pilih nama supplier)
                Tables\Filters\SelectFilter::make('customer_name')
                    ->label('Filter Supplier')
                    ->options(fn() => Invoice::query()->pluck('customer_name', 'customer_name')->toArray())
                    ->searchable(),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('No. Nota')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),
                Tables\Columns\TextColumn::make('date')
                    ->label('Tanggal Masuk')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Supplier')
                    ->searchable(),
                Tables\Columns\TextColumn::make('invoice_items_count')
                    ->counts('invoiceItems')
                    ->label('Jml Ikan')
                    ->badge()
                    ->color('info')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('total_tagihan')
                    ->label('Total Rupiah')
                    ->getStateUsing(function ($record) {
                        return $record->invoiceItems->sum('total_price');
                    })
                    ->money('IDR', locale: 'id')
                    ->weight('bold')
                    ->alignRight(),
            ])
            ->defaultSort('date', 'desc')
            ->actions([
                Tables\Actions\EditAction::make()->label('Ubah'),
                Tables\Actions\Action::make('print')
                    ->label('Cetak Nota')
                    ->icon('heroicon-o-printer')
                    ->url(fn(Invoice $record) => route('invoice.pdf', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
