<?php

namespace App\Filament\Resources\ExportResource\Pages;

use App\Filament\Resources\ExportResource;
use App\Models\InvoiceItem;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditExport extends EditRecord
{
    protected static string $resource = ExportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // TOMBOL PILIH ITEM
            Actions\Action::make('add_items')
                ->label('Ambil Stok Masuk')
                ->icon('heroicon-o-archive-box-arrow-down')
                ->form([
                    Select::make('item_ids')
                        ->label('Pilih Item dari Nota Supplier')
                        ->multiple()
                        ->options(function () {
                            return InvoiceItem::query()
                                ->whereNull('export_id') // Hanya yg belum dikirim
                                ->with(['product', 'invoice'])
                                ->get()
                                ->mapWithKeys(function ($item) {
                                    $label = "{$item->product->name} {$item->size} - {$item->weight}kg [{$item->invoice->customer_name}]";
                                    return [$item->id => $label];
                                });
                        })
                        ->preload(),
                ])
                ->action(function (array $data, $record) {
                    InvoiceItem::whereIn('id', $data['item_ids'])
                        ->update(['export_id' => $record->id]);

                    Notification::make()->title('Stok Masuk!')->success()->send();
                    $this->redirect(request()->header('Referer')); // Refresh halaman
                }),

            Actions\DeleteAction::make(),
        ];
    }

    // PASANG WIDGET DI SINI
    protected function getFooterWidgets(): array
    {
        return [
            \App\Filament\Widgets\ExportVwStats::make([
                'record' => $this->getRecord(),
            ]),
        ];
    }
}
