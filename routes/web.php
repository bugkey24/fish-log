<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PdfController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/invoice/{id}/pdf', [PdfController::class, 'downloadInvoice'])->name('invoice.pdf');

Route::get('/export/{id}/pdf', [App\Http\Controllers\PdfController::class, 'downloadManifest'])->name('export.pdf');

Route::get('/recap/pdf', [App\Http\Controllers\PdfController::class, 'downloadRecap'])->name('recap.pdf');
