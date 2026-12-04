<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(Category::types());

        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'type' => $type,
            'is_active' => true,
            'created_by' => User::factory()->bendahara(),
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => ['type' => Category::TYPE_PEMASUKAN]);
    }

    public function expense(): static
    {
        return $this->state(fn () => ['type' => Category::TYPE_PENGELUARAN]);
    }

    public function active(): static
    {
        return $this->state(fn () => ['is_active' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
