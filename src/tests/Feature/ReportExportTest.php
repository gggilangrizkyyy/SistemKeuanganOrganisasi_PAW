<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $type, string $name): Category
    {
        $factory = $type === Category::TYPE_PEMASUKAN
            ? Category::factory()->income()
            : Category::factory()->expense();

        return $factory->create(['name' => $name]);
    }

    /**
     * Data uji: dua transaksi terverifikasi pada periode, satu belum
     * terverifikasi, dan satu terverifikasi di luar periode.
     */
    private function seedReportData(): User
    {
        $bendahara = User::factory()->bendahara()->create();
        $incomeCategory = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $expenseCategory = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Rapat');

        Transaction::factory()->income()->verified()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 500_000,
            'transaction_date' => '2026-10-05',
            'description' => 'Iuran Anggota Oktober',
            'created_by' => $bendahara->id,
        ]);

        Transaction::factory()->expense()->verified()->create([
            'category_id' => $expenseCategory->id,
            'amount' => 200_000,
            'transaction_date' => '2026-10-10',
            'description' => 'Konsumsi Rapat',
            'created_by' => $bendahara->id,
        ]);

        Transaction::factory()->income()->pending()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 999_000,
            'transaction_date' => '2026-10-06',
            'description' => 'Belum Diverifikasi',
            'created_by' => $bendahara->id,
        ]);

        Transaction::factory()->income()->verified()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 777_000,
            'transaction_date' => '2026-09-30',
            'description' => 'Di Luar Periode',
            'created_by' => $bendahara->id,
        ]);

        return $bendahara;
    }

    private function export(User $user, string $format, array $period = ['date_from' => '2026-10-01', 'date_to' => '2026-10-31']): TestResponse
    {
        return $this->actingAs($user)->get(route('reports.export', [
            'format' => $format,
            ...$period,
        ]));
    }

    public function test_guest_is_redirected_from_export(): void
    {
        $this->get(route('reports.export', ['format' => 'csv']))
            ->assertRedirect(route('login'));
    }

    public function test_bendahara_and_ketua_can_export_csv(): void
    {
        $bendahara = $this->seedReportData();
        $ketua = User::factory()->ketua()->create();

        foreach ([$bendahara, $ketua] as $user) {
            $response = $this->export($user, 'csv');

            $response->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8')
                ->assertDownload('laporan-2026-10-01_sd_2026-10-31.csv');

            $csv = $response->streamedContent();

            $this->assertStringContainsString('Laporan Keuangan Kas HIMATIF', $csv);
            $this->assertStringContainsString('Iuran Anggota Oktober', $csv);
            $this->assertStringContainsString('Konsumsi Rapat', $csv);
            $this->assertStringNotContainsString('Belum Diverifikasi', $csv);
            $this->assertStringNotContainsString('Di Luar Periode', $csv);
            $this->assertStringContainsString('500000.00', $csv);
            $this->assertStringContainsString('200000.00', $csv);
            $this->assertStringContainsString('300000.00', $csv);
        }
    }

    public function test_csv_orders_transactions_chronologically_and_contains_header_columns(): void
    {
        $bendahara = $this->seedReportData();

        $csv = $this->export($bendahara, 'csv')->streamedContent();

        $this->assertStringContainsString('Tanggal,Keterangan,Kategori,Jenis,"Nominal (Rp)",Status,"Dicatat oleh"', $csv);
        $this->assertLessThan(
            strpos($csv, 'Konsumsi Rapat'),
            strpos($csv, 'Iuran Anggota Oktober'),
        );
    }

    public function test_csv_escapes_spreadsheet_formulas_from_user_input(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        Transaction::factory()->income()->verified()->create([
            'category_id' => $category->id,
            'amount' => 100_000,
            'transaction_date' => '2026-10-05',
            'description' => '=SUM(1,1)',
            'created_by' => $bendahara->id,
        ]);

        $csv = $this->export($bendahara, 'csv')->streamedContent();

        $this->assertStringContainsString("'=SUM(1,1)", $csv);
    }

    public function test_empty_period_exports_csv_without_error(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        $response = $this->export($bendahara, 'csv', [
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
        ]);

        $response->assertOk();

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Laporan Keuangan Kas HIMATIF', $csv);
        $this->assertStringContainsString('0.00', $csv);
    }

    public function test_bendahara_can_export_pdf(): void
    {
        $bendahara = $this->seedReportData();

        $response = $this->export($bendahara, 'pdf');

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('laporan-2026-10-01_sd_2026-10-31.pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertGreaterThan(1_000, strlen($response->getContent()));
    }

    public function test_ketua_can_export_pdf(): void
    {
        $this->seedReportData();

        $this->export(User::factory()->ketua()->create(), 'pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_invalid_export_format_is_rejected(): void
    {
        $bendahara = $this->seedReportData();

        $this->actingAs($bendahara)
            ->from(route('reports.index'))
            ->get(route('reports.export', ['format' => 'xlsx']))
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors('format');
    }

    public function test_invalid_period_is_rejected_for_export(): void
    {
        $bendahara = $this->seedReportData();

        $this->actingAs($bendahara)
            ->from(route('reports.index'))
            ->get(route('reports.export', [
                'format' => 'csv',
                'date_from' => '2026-10-31',
                'date_to' => '2026-10-01',
            ]))
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors('date_to');
    }
}
