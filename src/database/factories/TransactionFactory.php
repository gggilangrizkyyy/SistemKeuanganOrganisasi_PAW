<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(Transaction::types());

        return [
            'category_id' => Category::factory()->state(['type' => $type]),
            'type' => $type,
            'amount' => fake()->randomFloat(2, 10_000, 5_000_000),
            'transaction_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'description' => fake()->sentence(6),
            'status' => Transaction::STATUS_DRAFT,
            'created_by' => User::factory()->bendahara(),
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => [
            'type' => Transaction::TYPE_PEMASUKAN,
            'category_id' => Category::factory()->income(),
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn () => [
            'type' => Transaction::TYPE_PENGELUARAN,
            'category_id' => Category::factory()->expense(),
        ]);
    }

    public function verified(?User $verifier = null): static
    {
        return $this->state(fn () => [
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'verified_by' => $verifier?->id ?? User::factory()->ketua(),
            'verified_at' => now(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => Transaction::STATUS_MENUNGGU_VERIFIKASI]);
    }

    public function rejected(string $reason = 'Bukti tidak sesuai dengan nominal transaksi.'): static
    {
        return $this->state(fn () => [
            'status' => Transaction::STATUS_DITOLAK,
            'rejection_reason' => $reason,
        ]);
    }
}
