<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak audit hanya-tambah (PRD 10.1, FR-11).
     */
    public function up(): void
    {
        Schema::create('transaction_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            // JSONB hanya PostgreSQL; SQLite pakai longtext agar test SQLite tetap jalan.
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('old_values')->nullable();
                $table->jsonb('new_values')->nullable();
            } else {
                $table->longtext('old_values')->nullable();
                $table->longtext('new_values')->nullable();
            }
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['transaction_id', 'created_at']);
        });

        // CHECK constraint (PostgreSQL only)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE transaction_audit_logs ADD CONSTRAINT transaction_audit_logs_action_check CHECK (action IN ('updated', 'deleted', 'submitted', 'verified', 'rejected'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_audit_logs');
    }
};
