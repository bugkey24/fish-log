<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExportResource\Pages;
use App\Models\Export;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\Action;

class ExportResource extends Resource
{
    protected static ?string $model = Export::class;

    protected static ?string $modelLabel = 'Pengiriman Ekspor';
    protected static ?string $navigationLabel = 'Pengiriman Ekspor';
    protected static ?string $navigationIcon = 'heroicon-o-truck'; // Ikon: Truk (Logistik)
    protected static ?string $navigationGroup = 'Logistik & Ekspor';
    protected static ?int $navigationSort = 1;

    // BAGIAN INI YANG MEMBUAT KOLOM INPUT MUNCUL DI HALAMAN CREATE
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pengiriman')
                    ->schema([
                        // Input Kode (Misal: EXP-001)
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Pengiriman')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('Contoh: EXP-JAN-2026'),

                        // Input Tanggal
                        Forms\Components\DatePicker::make('date')
                            ->label('Tanggal Ekspor')
                            ->required()
                            ->default(now()),

                        // Input Tujuan
                        Forms\Components\TextInput::make('destination')
                            ->label('Tujuan')
                            ->placeholder('Contoh: Taiwan, China'),

                        // Status Pengiriman
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft / Persiapan',
                                'closed' => 'Selesai / Dikirim',
                            ])
                            ->default('draft')
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode Pengiriman')
                    ->searchable()
                    ->weight('bold')
                    ->copyable(),

                Tables\Columns\TextColumn::make('date')
                    ->label('Tgl Ekspor')
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('destination')
                    ->label('Negara Tujuan')
                    ->searchable()
                    ->icon('heroicon-m-map-pin'),

                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Jml Item')
                    ->badge()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'draft' => 'gray',
                        'closed' => 'success',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'draft' => 'Persiapan (Draft)',
                        'closed' => 'Terkirim (Closed)',
                    }),
            ])
            ->defaultSort('date', 'desc')

            // 1. FITUR FILTER (Sesuai Permintaan)
            ->filters([
                // Filter Tanggal
                Filter::make('rentang_tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('dari_tanggal')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('sampai_tanggal')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['dari_tanggal'], fn($q, $d) => $q->whereDate('date', '>=', $d))
                            ->when($data['sampai_tanggal'], fn($q, $d) => $q->whereDate('date', '<=', $d));
                    }),

                // Filter Status (Draft/Closed)
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Persiapan (Draft)',
                        'closed' => 'Terkirim (Closed)',
                    ]),

                // Filter Tujuan (Ambil unik dari database)
                SelectFilter::make('destination')
                    ->label('Tujuan')
                    ->options(fn() => \App\Models\Export::query()->pluck('destination', 'destination')->toArray()),
            ])

            // 2. FITUR TOMBOL (Print & Edit)
            ->actions([
                Tables\Actions\EditAction::make()->label('Kelola'),

                // Tombol Print Manifest
                Action::make('print')
                    ->label('Cetak Manifest')
                    ->icon('heroicon-o-printer')
                    ->color('warning') // Warna Kuning biar beda dengan Edit
                    ->url(fn(\App\Models\Export $record) => route('export.pdf', $record))
                    ->openUrlInNewTab(), // Buka tab baru (Preview)
            ])

            // 3. FITUR BULK ACTION (Hapus Masal)
            // Ini memungkinkan Anda mencentang banyak baris lalu menghapusnya sekaligus
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExports::route('/'),
            'create' => Pages\CreateExport::route('/create'),
            'edit' => Pages\EditExport::route('/{record}/edit'),
        ];
    }
}
