<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            // Relasi ke Header Nota
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            // Relasi ke Master Ikan
            $table->foreignId('product_id')->constrained();

            // Data sesuai kolom Excel
            $table->string('size')->nullable(); // 1 UP, 2 UP, MIX
            $table->decimal('weight', 10, 2)->default(0); // Berat (Kg)
            $table->integer('pcs')->default(0); // Jumlah Ekor

            $table->decimal('netto', 10, 2)->nullable(); // Berat Bersih (jika ada potongan basket)
            $table->decimal('price', 15, 2)->default(0); // Harga Satuan
            $table->decimal('total_price', 15, 2)->default(0); // Total (Weight/Netto * Price)

            $table->string('correction')->nullable(); // Catatan koreksi
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
