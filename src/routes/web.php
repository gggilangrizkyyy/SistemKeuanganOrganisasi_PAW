<?php

use App\Http\Controllers\CategoryController;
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

    // Kategori: daftar dapat dilihat kedua role (PG-03).
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');

    /*
     * Hanya Bendahara: CRUD kategori, transaksi, dan bukti.
     * Route konkret ditambahkan pada F5–F7 di dalam grup ini.
     */
    Route::middleware('role:'.Role::BENDAHARA)->group(function () {
        Route::get('/categories/create', [CategoryController::class, 'create'])
            ->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])
            ->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
            ->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])
            ->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->name('categories.destroy');
        Route::patch('/categories/{category}/toggle', [CategoryController::class, 'toggle'])
            ->name('categories.toggle');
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
