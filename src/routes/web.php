<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\VerificationController;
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
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Profil & ganti password: semua pengguna yang login (FR-12 opsional).
    Route::get('/profil', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])
        ->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password');

    // Kategori: daftar dapat dilihat kedua role (PG-03).
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');

    // Transaksi: daftar dan detail dapat dilihat kedua role (PG-05, PG-07).
    Route::get('/transactions', [TransactionController::class, 'index'])
        ->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])
        ->whereNumber('transaction')
        ->name('transactions.show');

    // Laporan & grafik: kedua role (FR-07).
    Route::get('/laporan', [ReportController::class, 'index'])
        ->name('reports.index');

    // Ekspor CSV/PDF periode terpilih: kedua role (FR-12 opsional).
    Route::get('/laporan/ekspor', [ReportController::class, 'export'])
        ->name('reports.export');

    // Bukti: unduh/pratinjau untuk kedua role (PG-07, PG-08).
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])
        ->whereNumber('attachment')
        ->name('attachments.show');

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

        Route::get('/transactions/create', [TransactionController::class, 'create'])
            ->name('transactions.create');
        Route::post('/transactions', [TransactionController::class, 'store'])
            ->name('transactions.store');
        Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])
            ->whereNumber('transaction')
            ->name('transactions.edit');
        Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])
            ->whereNumber('transaction')
            ->name('transactions.update');
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])
            ->whereNumber('transaction')
            ->name('transactions.destroy');
        Route::post('/transactions/{transaction}/submit', [TransactionController::class, 'submit'])
            ->whereNumber('transaction')
            ->name('transactions.submit');

        // Bukti: unggah/hapus hanya Bendahara pada draft/ditolak (Policy: upload).
        Route::post('/transactions/{transaction}/attachments', [AttachmentController::class, 'store'])
            ->whereNumber('transaction')
            ->name('attachments.store');
        Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])
            ->whereNumber('attachment')
            ->name('attachments.destroy');
    });

    /*
     * Hanya Ketua/Pengawas: verifikasi dan jejak audit.
     * Route konkret ditambahkan pada F8 dan F11 di dalam grup ini.
     */
    Route::middleware('role:'.Role::KETUA_PENGAWAS)->group(function () {
        Route::get('/verifikasi', [VerificationController::class, 'index'])
            ->name('verifications.index');
        Route::post('/verifikasi/{transaction}/setujui', [VerificationController::class, 'approve'])
            ->whereNumber('transaction')
            ->name('verifications.approve');
        Route::post('/verifikasi/{transaction}/tolak', [VerificationController::class, 'reject'])
            ->whereNumber('transaction')
            ->name('verifications.reject');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');
    });
});

require __DIR__.'/auth.php';
