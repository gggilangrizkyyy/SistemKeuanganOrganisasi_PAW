<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->slug(1),
            'display_name' => fake()->words(2, true),
        ];
    }

    public function bendahara(): static
    {
        return $this->state(fn () => [
            'name' => Role::BENDAHARA,
            'display_name' => 'Bendahara',
        ]);
    }

    public function ketua(): static
    {
        return $this->state(fn () => [
            'name' => Role::KETUA_PENGAWAS,
            'display_name' => 'Ketua/Pengawas',
        ]);
    }
}
