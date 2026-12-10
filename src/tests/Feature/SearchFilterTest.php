<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SearchFilterTest extends TestCase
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

    public function test_tc23_combined_filters_return_only_matching_rows(): void
    {
        $bendahara = $this->bendahara();
        $expenseCategory = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');
        $otherCategory = $this->category(Category::TYPE_PENGELUARAN, 'Transportasi');
        $incomeCategory = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        $matches = [
            $this->transaction($bendahara, $expenseCategory, 'pengeluaran', 'terverifikasi', '2026-10-01', 'Cocok pengeluaran awal'),
            $this->transaction($bendahara, $expenseCategory, 'pengeluaran', 'terverifikasi', '2026-10-15', 'Cocok pengeluaran akhir'),
        ];

        $this->transaction($bendahara, $expenseCategory, 'pengeluaran', 'terverifikasi', '2026-10-16', 'Di luar rentang tanggal');
        $this->transaction($bendahara, $expenseCategory, 'pengeluaran', 'menunggu_verifikasi', '2026-10-10', 'Status belum terverifikasi');
        $this->transaction($bendahara, $incomeCategory, 'pemasukan', 'terverifikasi', '2026-10-10', 'Jenis pemasukan salah');
        $this->transaction($bendahara, $otherCategory, 'pengeluaran', 'terverifikasi', '2026-10-10', 'Kategori lain salah');

        $response = $this->actingAs($bendahara)->get(route('transactions.index', [
            'type' => Transaction::TYPE_PENGELUARAN,
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'category_id' => $expenseCategory->id,
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-15',
        ]));

        $response->assertOk()
            ->assertSee($matches[0]->description)
            ->assertSee($matches[1]->description)
            ->assertDontSee('Di luar rentang tanggal')
            ->assertDontSee('Status belum terverifikasi')
            ->assertDontSee('Jenis pemasukan salah')
            ->assertDontSee('Kategori lain salah')
            ->assertSee('dari 2 transaksi');

        $this->assertSame(2, $response->viewData('transactions')->total());
    }

    public function test_filters_survive_pagination_with_query_string(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');

        foreach (range(1, 40) as $index) {
            $this->transaction(
                $bendahara,
                $category,
                'pengeluaran',
                'terverifikasi',
                '2026-10-10',
                'Transaksi filter #'.$index,
            );
        }

        $response = $this->actingAs($bendahara)->get(route('transactions.index', [
            'type' => Transaction::TYPE_PENGELUARAN,
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'category_id' => $category->id,
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-31',
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertSee('dari 40 transaksi')
            ->assertSee('Transaksi filter #25');

        $paginator = $response->viewData('transactions');

        $this->assertSame(15, $paginator->perPage());
        $this->assertSame(2, $paginator->currentPage());
        $this->assertSame(3, $paginator->lastPage());

        $secondPageUrl = $paginator->url(2);

        foreach (['type=pengeluaran', 'status=terverifikasi', 'category_id='.$category->id, 'date_from=2026-10-01', 'date_to=2026-10-31'] as $expected) {
            $this->assertStringContainsString($expected, $secondPageUrl);
        }
    }

    public function test_empty_search_result_shows_data_tidak_ditemukan(): void
    {
        $this->actingAs($this->bendahara())
            ->get(route('transactions.index', ['q' => 'tidak-ada-yang-cocok']))
            ->assertOk()
            ->assertSee('Data tidak ditemukan')
            ->assertDontSee('Belum ada transaksi pada periode ini');
    }

    public function test_keyword_is_treated_as_plain_text_not_sql(): void
    {
        $bendahara = $this->bendahara();

        $needle = $this->transaction(
            $bendahara,
            $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota'),
            'pemasukan',
            'draft',
            '2026-10-10',
            "Laporan ' OR 1=1 --",
        );
        $other = $this->transaction(
            $bendahara,
            $this->category(Category::TYPE_PEMASUKAN, 'Sponsor'),
            'pemasukan',
            'draft',
            '2026-10-11',
            'Transaksi biasa',
        );

        $response = $this->actingAs($bendahara)
            ->get(route('transactions.index', ['q' => "' OR 1=1 --"]));

        $response->assertOk()
            ->assertSee($needle->description)
            ->assertDontSee($other->description);

        $this->assertSame(1, $response->viewData('transactions')->total());
    }

    public function test_invalid_date_range_shows_indonesian_message(): void
    {
        $response = $this->actingAs($this->bendahara())
            ->from(route('transactions.index'))
            ->get(route('transactions.index', ['date_from' => '2026-10-31', 'date_to' => '2026-10-01']));

        $response->assertRedirect(route('transactions.index'))
            ->assertSessionHasErrors('date_to');

        $this->assertSame(
            'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            session('errors')->first('date_to'),
        );

        $this->actingAs($this->bendahara())
            ->from(route('transactions.index'))
            ->followingRedirects()
            ->get(route('transactions.index', ['date_from' => '2026-10-31', 'date_to' => '2026-10-01']))
            ->assertOk()
            ->assertSee('Tanggal akhir tidak boleh lebih awal dari tanggal awal.');
    }

    public function test_filter_bar_has_every_control_and_reset_button(): void
    {
        $this->actingAs($this->bendahara())
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee('name="type"', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSee('Reset')
            ->assertSee('Semua jenis')
            ->assertSee('Semua status')
            ->assertSee('Semua kategori');
    }

    public function test_large_dataset_filter_uses_at_most_15_queries(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');

        foreach (range(1, 120) as $index) {
            $this->transaction(
                $bendahara,
                $category,
                'pengeluaran',
                $index % 4 === 0 ? 'menunggu_verifikasi' : 'terverifikasi',
                '2026-10-'.str_pad((string) (($index % 28) + 1), 2, '0', STR_PAD_LEFT),
                'Transaksi dummy #'.$index,
            );
        }

        DB::enableQueryLog();

        $response = $this->actingAs($bendahara)->get(route('transactions.index', [
            'type' => Transaction::TYPE_PENGELUARAN,
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'category_id' => $category->id,
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-31',
        ]));

        $response->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(15, $queryCount, "Filter transaksi menjalankan {$queryCount} query.");
        $this->assertSame(90, $response->viewData('transactions')->total());
    }

    private function transaction(
        User $creator,
        Category $category,
        string $type,
        string $status,
        string $date,
        string $description,
    ): Transaction {
        $factory = $type === Transaction::TYPE_PEMASUKAN
            ? Transaction::factory()->income()
            : Transaction::factory()->expense();

        return $factory->create([
            'category_id' => $category->id,
            'status' => $status,
            'transaction_date' => $date,
            'description' => $description,
            'amount' => 100_000,
            'created_by' => $creator->id,
        ]);
    }
}
