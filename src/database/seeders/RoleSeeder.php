<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Role::factory()->create([
            'name' => Role::BENDAHARA,
            'display_name' => 'Bendahara',
        ]);

        Role::factory()->create([
            'name' => Role::KETUA_PENGAWAS,
            'display_name' => 'Ketua/Pengawas',
        ]);
    }
}
