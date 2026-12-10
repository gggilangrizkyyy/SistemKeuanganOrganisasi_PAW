<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function bendahara(): User
    {
        return User::factory()->bendahara()->create();
    }

    private function ketua(): User
    {
        return User::factory()->ketua()->create();
    }

    public function test_dashboard_shows_seeded_balance_of_1250000(): void
    {
        Storage::fake('private');
        $this->seed();

        $this->actingAs($this->bendahara())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp 1.250.000')
            ->assertSee('Saldo Kas Terverifikasi')
            ->assertDontSee('Saldo kas saat ini negatif');
    }

    public function test_draft_pending_and_rejected_transactions_do_not_change_balance(): void
    {
        $bendahara = $this->bendahara();

        Transaction::factory()->income()->verified()->create([
            'amount' => 1_000_000,
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->income()->create(['amount' => 900_000, 'created_by' => $bendahara->id]);
        Transaction::factory()->expense()->pending()->create(['amount' => 800_000, 'created_by' => $bendahara->id]);
        Transaction::factory()->expense()->rejected()->create(['amount' => 700_000, 'created_by' => $bendahara->id]);

        $this->assertSame(1_000_000.0, app(BalanceService::class)->balance());

        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp 1.000.000');
    }

    public function test_soft_deleted_verified_transaction_is_excluded_from_balance(): void
    {
        $bendahara = $this->bendahara();
        $transaction = Transaction::factory()->income()->verified()->create([
            'amount' => 500_000,
            'created_by' => $bendahara->id,
        ]);

        $this->assertSame(500_000.0, app(BalanceService::class)->balance());

        $transaction->delete();

        $this->assertSame(0.0, app(BalanceService::class)->balance());
    }

    public function test_editing_verified_transaction_removes_it_from_balance_until_reverified(): void
    {
        $bendahara = $this->bendahara();
        $transaction = Transaction::factory()->income()->verified()->create([
            'amount' => 400_000,
            'created_by' => $bendahara->id,
        ]);

        $this->assertSame(400_000.0, app(BalanceService::class)->balance());

        app(TransactionService::class)->update(
            $transaction,
            $bendahara,
            [
                'category_id' => $transaction->category_id,
                'type' => $transaction->type,
                'amount' => 450_000,
                'transaction_date' => $transaction->transaction_date->toDateString(),
                'description' => 'Nominal dikoreksi',
            ],
            'Koreksi nominal sesuai bukti terbaru.',
        );

        $this->assertSame(0.0, app(BalanceService::class)->balance());
    }

    public function test_monthly_income_and_expense_only_include_current_month_verified(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));
        $bendahara = $this->bendahara();

        Transaction::factory()->income()->verified()->create([
            'amount' => 300_000,
            'transaction_date' => '2026-12-01',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->income()->verified()->create([
            'amount' => 999_000,
            'transaction_date' => '2026-11-30',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->expense()->verified()->create([
            'amount' => 125_000,
            'transaction_date' => '2026-12-31',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->expense()->pending()->create([
            'amount' => 50_000,
            'transaction_date' => '2026-12-10',
            'created_by' => $bendahara->id,
        ]);

        $service = app(BalanceService::class);

        $this->assertSame(300_000.0, $service->incomeThisMonth());
        $this->assertSame(125_000.0, $service->expenseThisMonth());
        $this->assertSame(1_174_000.0, $service->balance());
    }

    public function test_queue_count_is_role_specific(): void
    {
        $bendahara = $this->bendahara();

        Transaction::factory()->income()->pending()->count(2)->create(['created_by' => $bendahara->id]);
        Transaction::factory()->income()->create(['created_by' => $bendahara->id]);
        Transaction::factory()->expense()->create(['created_by' => $bendahara->id]);
        Transaction::factory()->expense()->rejected()->create(['created_by' => $bendahara->id]);

        $this->actingAs($this->ketua())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 transaksi')
            ->assertSee('Periksa Sekarang')
            ->assertDontSee('Tindak Lanjuti');

        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('3 transaksi')
            ->assertSee('Tindak Lanjuti')
            ->assertDontSee('Periksa Sekarang');
    }

    public function test_negative_balance_shows_warning(): void
    {
        $bendahara = $this->bendahara();

        Transaction::factory()->expense()->verified()->create([
            'amount' => 800_000,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Saldo kas saat ini negatif')
            ->assertSee('-Rp 800.000')
            ->assertSee('kpi-card--negative', false);
    }

    public function test_recent_transactions_are_limited_to_five_and_ordered_by_date(): void
    {
        $bendahara = $this->bendahara();

        foreach (range(1, 6) as $day) {
            Transaction::factory()->income()->create([
                'amount' => 100_000,
                'transaction_date' => '2026-11-0'.$day,
                'description' => 'Transaksi tanggal '.$day,
                'created_by' => $bendahara->id,
            ]);
        }

        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Transaksi tanggal 6')
            ->assertSee('Transaksi tanggal 2')
            ->assertDontSee('Transaksi tanggal 1');
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
