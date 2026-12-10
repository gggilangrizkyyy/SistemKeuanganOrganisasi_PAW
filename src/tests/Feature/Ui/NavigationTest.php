<?php

namespace Tests\Feature\Ui;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Menu hanya dirender jika route modul sudah tersedia (F5–F11).
        Route::get('/__test/transactions', fn () => '')->name('transactions.index');
        Route::get('/__test/categories', fn () => '')->name('categories.index');
        Route::get('/__test/reports', fn () => '')->name('reports.index');
        Route::get('/__test/verifications', fn () => '')->name('verifications.index');
        Route::get('/__test/audit-logs', fn () => '')->name('audit-logs.index');

        // Route yang didaftarkan setelah bootstrap perlu menyegarkan name lookup.
        Route::getRoutes()->refreshNameLookups();
    }

    public function test_ketua_sees_verification_badge_and_audit_menu(): void
    {
        $ketua = User::factory()->ketua()->create();
        $bendahara = User::factory()->bendahara()->create();

        Transaction::factory()->count(2)->pending()->create([
            'created_by' => $bendahara->id,
        ]);

        $response = $this->actingAs($ketua)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Transaksi');
        $response->assertSee('Kategori');
        $response->assertSee('Laporan');
        $response->assertSee('Verifikasi');
        $response->assertSee('Jejak Audit');
        $response->assertSee('badge-queue', false);
        $response->assertSee('aria-label="Verifikasi, 2 transaksi menunggu"', false);
        $response->assertSee('Ketua/Pengawas');
    }

    public function test_bendahara_does_not_see_verification_or_audit_menu(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        Transaction::factory()->count(2)->pending()->create([
            'created_by' => $bendahara->id,
        ]);

        $response = $this->actingAs($bendahara)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Transaksi');
        $response->assertSee('Kategori');
        $response->assertSee('Laporan');
        $response->assertDontSee('href="'.route('verifications.index').'"', false);
        $response->assertDontSee('Jejak Audit');
        $response->assertDontSee('badge-queue', false);
        $response->assertSee('Bendahara');
    }

    public function test_navbar_uses_container_xxl_and_responsive_navbar(): void
    {
        $this->actingAs(User::factory()->bendahara()->create());

        $response = $this->get('/dashboard');

        $response->assertSee('navbar navbar-expand-lg', false);
        $response->assertSee('container-xxl', false);
        $response->assertSee('id="main-content"', false);
        $response->assertSee('data-theme-value="light"', false);
        $response->assertSee('data-theme-value="dark"', false);
        $response->assertSee('data-theme-value="auto"', false);
    }
}
