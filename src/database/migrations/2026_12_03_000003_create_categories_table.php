<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kategori transaksi (PRD 10.1, BR-06).
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 12);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // CHECK type (PostgreSQL only; SQLite tidak mendukung ALTER TABLE ADD CONSTRAINT)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_type_check CHECK (type IN ('pemasukan', 'pengeluaran'))");
        }

        // Nama unik per jenis tanpa membedakan huruf besar/kecil (BR-06)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX categories_type_name_unique ON categories (type, LOWER(name))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
