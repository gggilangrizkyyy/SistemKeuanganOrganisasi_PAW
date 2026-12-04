<?php

use App\Models\Role;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route web
|--------------------------------------------------------------------------
| Satu pemilik per bagian (lihat CONTRIBUTING.md §5). Semua route internal
| wajib melewati middleware `auth`; aksi tulis dibatasi lagi dengan `role`.
| Modul ditambahkan sesuai fase: kategori (F5), transaksi (F6), bukti (F7),
| verifikasi (F8), laporan (F10), audit (F11).
*/

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    /*
     * Hanya Bendahara: CRUD kategori, transaksi, dan bukti.
     * Route konkret ditambahkan pada F5–F7 di dalam grup ini.
     */
    Route::middleware('role:'.Role::BENDAHARA)->group(function () {
        //
    });

    /*
     * Hanya Ketua/Pengawas: verifikasi dan jejak audit.
     * Route konkret ditambahkan pada F8 dan F11 di dalam grup ini.
     */
    Route::middleware('role:'.Role::KETUA_PENGAWAS)->group(function () {
        //
    });
});

require __DIR__.'/auth.php';
