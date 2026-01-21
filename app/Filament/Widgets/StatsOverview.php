<?php

namespace App\Filament\Widgets;

use App\Models\Export;
use App\Models\Invoice; // Hapus ini jika tidak dipakai, atau biarkan
use App\Models\InvoiceItem;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;
    protected static ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        // 1. Stok Gudang (Item yang belum dikirim / export_id NULL)
        $stokGudang = InvoiceItem::whereNull('export_id')->sum('weight');

        // 2. PEMBELIAN BULAN INI (REVISI LOGIC)
        // Kita hitung dari invoice_items, tapi difilter berdasarkan tanggal notanya
        $pembelianBulanIni = InvoiceItem::whereHas('invoice', function ($query) {
            $query->whereMonth('date', now()->month)
                ->whereYear('date', now()->year);
        })->sum('total_price');

        // 3. Jumlah Pengiriman Bulan Ini
        $eksporBulanIni = Export::whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->count();

        return [
            Stat::make('Stok di Gudang', number_format($stokGudang, 1) . ' Kg')
                ->description('Siap untuk diekspor')
                ->descriptionIcon('heroicon-m-archive-box')
                ->color('warning'),

            Stat::make('Pembelian Bulan Ini', 'Rp ' . number_format($pembelianBulanIni, 0, ',', '.'))
                ->description('Total belanja ke supplier')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger'),

            Stat::make('Pengiriman Bulan Ini', $eksporBulanIni . ' Kontainer')
                ->description('Total shipment dibuat')
                ->descriptionIcon('heroicon-m-truck')
                ->color('success'),
        ];
    }
}
