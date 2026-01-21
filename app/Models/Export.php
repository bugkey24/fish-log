<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Export extends Model
{
    protected $guarded = []; // Izinkan semua kolom diisi

    // Relasi: Satu export punya banyak item nota
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'export_id');
    }
}
