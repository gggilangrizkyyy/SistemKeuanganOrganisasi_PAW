<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peran pengguna (PRD 10.1). Hanya dua nilai yang dipakai aplikasi.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->string('display_name', 50);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
