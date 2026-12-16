<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $bendahara = User::query()
            ->where('role_id', Role::query()->where('name', Role::BENDAHARA)->value('id'))
            ->firstOrFail();

        $categories = [
            ['name' => 'Iuran Anggota', 'type' => Category::TYPE_PEMASUKAN],
            ['name' => 'Sponsor', 'type' => Category::TYPE_PEMASUKAN],
            ['name' => 'Lainnya', 'type' => Category::TYPE_PEMASUKAN],
            ['name' => 'Konsumsi Acara', 'type' => Category::TYPE_PENGELUARAN],
            ['name' => 'Cetak Spanduk', 'type' => Category::TYPE_PENGELUARAN],
            ['name' => 'Lainnya', 'type' => Category::TYPE_PENGELUARAN],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['type' => $category['type'], 'name' => $category['name']],
                ['is_active' => true, 'created_by' => $bendahara->id],
            );
        }
    }
}
