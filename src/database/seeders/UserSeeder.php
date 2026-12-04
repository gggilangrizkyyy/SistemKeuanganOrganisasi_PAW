<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $bendaharaRole = Role::query()->where('name', Role::BENDAHARA)->firstOrFail();
        $ketuaRole = Role::query()->where('name', Role::KETUA_PENGAWAS)->firstOrFail();

        $bendahara = config('seed.bendahara');
        $ketua = config('seed.ketua');

        User::updateOrCreate(
            ['email' => $bendahara['email']],
            [
                'role_id' => $bendaharaRole->id,
                'name' => $bendahara['name'],
                'password' => Hash::make($bendahara['password']),
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => $ketua['email']],
            [
                'role_id' => $ketuaRole->id,
                'name' => $ketua['name'],
                'password' => Hash::make($ketua['password']),
                'email_verified_at' => now(),
            ],
        );
    }
}
