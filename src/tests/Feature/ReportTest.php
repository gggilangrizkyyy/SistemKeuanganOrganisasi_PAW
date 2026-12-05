<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function bendahara(): User
    {
        return User::factory()->bendahara()->create();
    }

    private function category(string $type, string $name): Category
    {
        $factory = $type === Category::TYPE_PEMASUKAN
            ? Category::factory()->income()
            : Category::factory()->expense();

        return $factory->create(['name' => $name]);
    }

    public function test_guest_is_redirected_from_reports(): void
    {
        $this->get(route('reports.index'))
            ->assertRedirect(route('login'));
    }

    public function test_bendahara_and_ketua_can_view_reports(): void
    {
        foreach ([$this->bendahara(), User::factory()->ketua()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('reports.index'))
                ->assertOk()
                ->assertSee('Laporan')
                ->assertSee('Total Pemasukan')
                ->assertSee('Total Pengeluaran')
                ->assertSee('Saldo Akhir Periode');
        }
    }

    public function test_period_totals_match_manual_calculation_and_only_count_verified(): void
    {
        $bendahara = $this->bendahara();
        $incomeCategory = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $expenseCategory = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');

        // Periode uji: 1-31 Oktober 2026.
        Transaction::factory()->income()->verified()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 500_000,
            'transaction_date' => '2026-10-05',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->income()->verified()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 250_000,
            'transaction_date' => '2026-10-31',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->expense()->verified()->create([
            'category_id' => $expenseCategory->id,
            'amount' => 300_000,
            'transaction_date' => '2026-10-10',
            'created_by' => $bendahara->id,
        ]);

        // Tidak boleh dihitung: di luar periode atau belum terverifikasi.
        Transaction::factory()->income()->verified()->create([
            'amount' => 9_000_000,
            'transaction_date' => '2026-09-30',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->expense()->pending()->create([
            'amount' => 1_200_000,
            'transaction_date' => '2026-10-15',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->expense()->rejected()->create([
            'amount' => 700_000,
            'transaction_date' => '2026-10-20',
            'created_by' => $bendahara->id,
        ]);

        $response = $this->actingAs($bendahara)
            ->get(route('reports.index', ['date_from' => '2026-10-01', 'date_to' => '2026-10-31']))
            ->assertOk();

        // Manual: pemasukan 750.000, pengeluaran 300.000, saldo 450.000.
        $response->assertSee('Rp 750.000');
        $response->assertSee('Rp 300.000');
        $response->assertSee('Rp 450.000');
        $response->assertSee('2026-10-01');
        $response->assertSee('2026-10-31');
        $response->assertDontSee('Rp 9.000.000');
        $response->assertDontSee('Rp 1.200.000');
        $response->assertDontSee('Rp 700.000');

        $totals = $response->viewData('income').'|'.$response->viewData('expense').'|'.$response->viewData('endingBalance');
        $this->assertSame('750000|300000|450000', $totals);
    }

    public function test_report_lists_only_verified_transactions_in_the_period(): void
    {
        $bendahara = $this->bendahara();

        $verified = Transaction::factory()->income()->verified()->create([
            'amount' => 100_000,
            'transaction_date' => '2026-10-15',
            'description' => 'Transaksi terverifikasi tampil',
            'created_by' => $bendahara->id,
        ]);
        $pending = Transaction::factory()->income()->pending()->create([
            'amount' => 100_000,
            'transaction_date' => '2026-10-16',
            'description' => 'Transaksi menunggu tidak tampil',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('reports.index', ['date_from' => '2026-10-01', 'date_to' => '2026-10-31']))
            ->assertOk()
            ->assertSee($verified->description)
            ->assertDontSee($pending->description);
    }

    public function test_empty_period_shows_empty_state_without_error(): void
    {
        $this->actingAs($this->bendahara())
            ->get(route('reports.index', ['date_from' => '2026-10-01', 'date_to' => '2026-10-31']))
            ->assertOk()
            ->assertSee('Belum ada data pada periode ini')
            ->assertSee('Rp 0');
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $this->actingAs($this->bendahara())
            ->from(route('reports.index'))
            ->get(route('reports.index', ['date_from' => '2026-10-31', 'date_to' => '2026-10-01']))
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors('date_to');
    }

    public function test_report_defaults_to_current_month(): void
    {
        $this->travelTo('2026-10-15 09:00:00');

        $this->actingAs($this->bendahara())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('2026-10-01')
            ->assertSee('2026-10-31');
    }

    public function test_chart_data_is_embedded_for_the_selected_period(): void
    {
        $bendahara = $this->bendahara();
        $incomeCategory = $this->category(Category::TYPE_PEMASUKAN, 'Sponsor');
        $expenseCategory = $this->category(Category::TYPE_PENGELUARAN, 'Transportasi');

        Transaction::factory()->income()->verified()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 200_000,
            'transaction_date' => '2026-10-02',
            'created_by' => $bendahara->id,
        ]);
        Transaction::factory()->expense()->verified()->create([
            'category_id' => $expenseCategory->id,
            'amount' => 75_000,
            'transaction_date' => '2026-10-03',
            'created_by' => $bendahara->id,
        ]);

        $response = $this->actingAs($bendahara)
            ->get(route('reports.index', ['date_from' => '2026-10-01', 'date_to' => '2026-10-31']))
            ->assertOk();

        // Data grafik dikirim via @json tanpa API terpisah.
        $response->assertSee('monthlyReportChart', false);
        $response->assertSee('categoryReportChart', false);
        $response->assertSee('maintainAspectRatio: false', false);
        $response->assertSee('responsive: true', false);
        $response->assertSee('themeChanged', false);
        $response->assertSee('Okt 2026');

        $monthly = $response->viewData('monthlyChart');
        $this->assertContains('Okt 2026', $monthly['labels']);
        $this->assertSame(200_000.0, array_sum($monthly['income']));
        $this->assertSame(75_000.0, array_sum($monthly['expense']));

        $category = $response->viewData('categoryChart');
        $this->assertSame(['Transportasi'], $category['labels']);
        $this->assertSame([75_000.0], $category['totals']);
    }

    public function test_income_and_expense_charts_have_correct_bar_colors(): void
    {
        $bendahara = $this->bendahara();

        Transaction::factory()->income()->verified()->create([
            'amount' => 100_000,
            'transaction_date' => '2026-10-02',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('reports.index', ['date_from' => '2026-10-01', 'date_to' => '2026-10-31']))
            ->assertOk()
            ->assertSee('#2E7D5B', false)
            ->assertSee('#C84B4B', false)
            ->assertSee('#4CAF82', false)
            ->assertSee('#E56B6B', false)
            ->assertSee('borderRadius: 6', false);
    }
}
