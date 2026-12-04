<?php

namespace Tests\Feature\Database;

use App\Models\Category;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededDatabaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seed_creates_expected_row_counts(): void
    {
        $this->assertSame(2, Role::count());
        $this->assertSame(2, User::count());
        $this->assertSame(4, Category::count());
        $this->assertSame(7, Transaction::count());
        $this->assertSame(2, TransactionAttachment::count());
    }

    public function test_seed_produces_expected_balance(): void
    {
        $this->assertSame(1250000.0, Transaction::balance());
    }

    public function test_seeded_users_have_expected_roles(): void
    {
        $bendahara = User::query()->where('email', 'bendahara@himatif.test')->firstOrFail();
        $ketua = User::query()->where('email', 'ketua@himatif.test')->firstOrFail();

        $this->assertTrue($bendahara->isBendahara());
        $this->assertTrue($ketua->isKetuaPengawas());
        $this->assertSame(Role::BENDAHARA, $bendahara->role->name);
        $this->assertSame(Role::KETUA_PENGAWAS, $ketua->role->name);
    }

    public function test_non_verified_transactions_do_not_affect_balance(): void
    {
        $before = Transaction::balance();

        Transaction::query()->pending()->firstOrFail()->update([
            'status' => Transaction::STATUS_DITOLAK,
            'rejection_reason' => 'Uji pengaruh saldo.',
        ]);

        $this->assertSame($before, Transaction::balance());
    }
}
