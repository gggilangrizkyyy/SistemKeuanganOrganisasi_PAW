<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Get users
        $bendahara = User::query()->where('role_id', Role::query()->where('name', Role::BENDAHARA)->value('id'))->firstOrFail();
        $ketua = User::query()->where('role_id', Role::query()->where('name', Role::KETUA_PENGAWAS)->value('id'))->firstOrFail();

        // Kategori dibuat oleh CategorySeeder; jangan membuat duplikat.
        $catIuran = Category::query()->where('type', Category::TYPE_PEMASUKAN)->where('name', 'Iuran Anggota')->firstOrFail();
        $catSponsor = Category::query()->where('type', Category::TYPE_PEMASUKAN)->where('name', 'Sponsor')->firstOrFail();
        $catKonsumsi = Category::query()->where('type', Category::TYPE_PENGELUARAN)->where('name', 'Konsumsi Acara')->firstOrFail();
        $catSpanduk = Category::query()->where('type', Category::TYPE_PENGELUARAN)->where('name', 'Cetak Spanduk')->firstOrFail();

        // Create transactions
        Transaction::create([
            'category_id' => $catIuran->id,
            'type' => Transaction::TYPE_PEMASUKAN,
            'amount' => 2000000,
            'transaction_date' => '2026-10-02',
            'description' => 'Iuran Anggota',
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'created_by' => $bendahara->id,
            'verified_by' => $ketua->id,
            'verified_at' => now(),
        ]);

        Transaction::create([
            'category_id' => $catSponsor->id,
            'type' => Transaction::TYPE_PEMASUKAN,
            'amount' => 500000,
            'transaction_date' => '2026-10-05',
            'description' => 'Sponsor',
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'created_by' => $ketua->id,
            'verified_by' => $ketua->id,
            'verified_at' => now(),
        ]);

        Transaction::create([
            'category_id' => $catKonsumsi->id,
            'type' => Transaction::TYPE_PENGELUARAN,
            'amount' => 750000,
            'transaction_date' => '2026-10-09',
            'description' => 'Konsumsi Acara',
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'created_by' => $bendahara->id,
            'verified_by' => $ketua->id,
            'verified_at' => now(),
        ]);

        Transaction::create([
            'category_id' => $catSpanduk->id,
            'type' => Transaction::TYPE_PENGELUARAN,
            'amount' => 500000,
            'transaction_date' => '2026-10-12',
            'description' => 'Cetak Spanduk',
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'created_by' => $bendahara->id,
            'verified_by' => $ketua->id,
            'verified_at' => now(),
        ]);

        Transaction::create([
            'category_id' => $catSponsor->id,
            'type' => Transaction::TYPE_PEMASUKAN,
            'amount' => 300000,
            'transaction_date' => '2026-10-15',
            'description' => 'Sponsor',
            'status' => Transaction::STATUS_MENUNGGU_VERIFIKASI,
            'created_by' => $ketua->id,
        ]);

        Transaction::create([
            'category_id' => $catKonsumsi->id,
            'type' => Transaction::TYPE_PENGELUARAN,
            'amount' => 400000,
            'transaction_date' => '2026-10-16',
            'description' => 'Konsumsi Acara',
            'status' => Transaction::STATUS_DITOLAK,
            'rejection_reason' => 'Alasan tidak sesuai dengan rencana anggaran.',
            'created_by' => $ketua->id,
        ]);

        Transaction::create([
            'category_id' => $catSpanduk->id,
            'type' => Transaction::TYPE_PENGELUARAN,
            'amount' => 100000,
            'transaction_date' => '2026-10-18',
            'description' => 'Cetak Spanduk',
            'status' => Transaction::STATUS_DRAFT,
            'created_by' => $ketua->id,
        ]);
    }
}
