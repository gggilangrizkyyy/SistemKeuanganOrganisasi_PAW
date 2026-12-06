<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * TC-N01: 1.000 transaksi, dashboard dan daftar tetap di bawah 3 detik
 * serta daftar memakai paling banyak 15 query.
 */
class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_thousand_transactions_stay_within_performance_budget(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->expense()->create();
        $now = Carbon::parse('2026-12-15 10:00:00');

        $this->travelTo($now);

        $rows = [];

        for ($index = 1; $index <= 1000; $index++) {
            $rows[] = [
                'category_id' => $category->id,
                'type' => Transaction::TYPE_PENGELUARAN,
                'amount' => 1000,
                'transaction_date' => $now->copy()->subDays($index % 300)->toDateString(),
                'description' => 'Beban operasional uji '.$index,
                'status' => Transaction::STATUS_TERVERIFIKASI,
                'created_by' => $bendahara->id,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            Transaction::query()->insert($chunk);
        }

        $startedAt = microtime(true);
        $this->actingAs($bendahara)->get(route('dashboard'))->assertOk();
        $dashboardSeconds = microtime(true) - $startedAt;

        DB::enableQueryLog();
        $startedAt = microtime(true);
        $response = $this->actingAs($bendahara)->get(route('transactions.index'));
        $listSeconds = microtime(true) - $startedAt;
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();

        $this->assertLessThan(3.0, $dashboardSeconds, "Dashboard membutuhkan {$dashboardSeconds} detik.");
        $this->assertLessThan(3.0, $listSeconds, "Daftar transaksi membutuhkan {$listSeconds} detik.");
        $this->assertLessThanOrEqual(15, $queryCount, "Daftar transaksi menjalankan {$queryCount} query.");
        $this->assertSame(1000, $response->viewData('transactions')->total());
    }
}
