<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji keamanan TC-S06…TC-S14 yang dapat diverifikasi otomatis.
 * Pemeriksaan deployment (port scan, HTTPS) dicatat manual di docs/testing.md.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function bendahara(): User
    {
        return User::factory()->bendahara()->create(['name' => 'Bendahara Uji']);
    }

    private function transactionWithDescription(User $creator, string $description): Transaction
    {
        return Transaction::factory()->expense()->create([
            'category_id' => Category::factory()->expense()->create()->id,
            'description' => $description,
            'created_by' => $creator->id,
        ]);
    }

    public function test_script_payload_in_description_is_escaped_on_index(): void
    {
        $bendahara = $this->bendahara();
        $this->transactionWithDescription($bendahara, '<script>alert(1)</script>');

        $this->actingAs($bendahara)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_script_payload_in_description_is_escaped_on_show_page(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->transactionWithDescription($bendahara, '<script>alert(1)</script>');

        $this->actingAs($bendahara)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_post_without_csrf_token_is_rejected(): void
    {
        $originalEnvironment = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            $this->actingAs($this->bendahara())
                ->post(route('categories.store'), [
                    'name' => 'Kategori Tanpa Token',
                    'type' => Category::TYPE_PEMASUKAN,
                ])
                ->assertStatus(419);
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $this->assertDatabaseMissing('categories', ['name' => 'Kategori Tanpa Token']);
    }
}
