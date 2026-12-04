<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transaksi pemasukan/pengeluaran (PRD 10.1, BR-01/BR-03).
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('type', 12);
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date');
            $table->string('description', 255);
            $table->string('status', 25)->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'transaction_date']);
            $table->index(['type', 'transaction_date']);
            $table->index('category_id');
            $table->index('created_by');
        });

        // CHECK constraints & partial index (PostgreSQL only)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('pemasukan', 'pengeluaran'))");
            DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_status_check CHECK (status IN ('draft', 'menunggu_verifikasi', 'terverifikasi', 'ditolak'))");
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_check CHECK (amount > 0)');

            // Indeks parsial untuk perhitungan saldo, grafik, dan laporan (PRD 10.3).
            DB::statement("CREATE INDEX transactions_verified_date_index ON transactions (transaction_date) WHERE status = 'terverifikasi' AND deleted_at IS NULL");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
