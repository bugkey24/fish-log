<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Relasi ke Master Ikan
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // --- BAGIAN INI YANG HILANG (PENYEBAB ERROR) ---
    // Relasi ke Nota Induk (Supplier)
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
    // -----------------------------------------------

    // Relasi ke Pengiriman (Export)
    public function export(): BelongsTo
    {
        return $this->belongsTo(Export::class);
    }
}
