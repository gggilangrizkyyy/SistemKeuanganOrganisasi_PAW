<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bukti transaksi (PRD 10.1, BR-07).
     */
    public function up(): void
    {
        Schema::create('transaction_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->string('original_name', 150);
            $table->string('stored_name', 100)->unique();
            $table->string('mime_type', 50);
            $table->integer('size_bytes');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('transaction_id');
        });

        // CHECK constraint (PostgreSQL only)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE transaction_attachments ADD CONSTRAINT transaction_attachments_size_bytes_check CHECK (size_bytes > 0 AND size_bytes <= 2097152)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_attachments');
    }
};
