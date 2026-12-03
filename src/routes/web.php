<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route web
|--------------------------------------------------------------------------
| Satu pemilik per bagian (lihat CONTRIBUTING.md §5). Tambahkan grup route
| modul di bawah ini sesuai fase: kategori (F5), transaksi (F6), bukti (F7),
| verifikasi (F8), laporan (F10), audit (F11).
*/

Route::redirect('/', '/dashboard');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

require __DIR__.'/auth.php';
