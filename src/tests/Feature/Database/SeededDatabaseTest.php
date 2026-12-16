<?php

namespace Tests\Feature\Database;

use App\Models\Category;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeededDatabaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        $this->seed();
    }

    public function test_seed_creates_expected_row_counts(): void
    {
        $this->assertSame(2, Role::count());
        $this->assertSame(2, User::count());
        $this->assertSame(6, Category::count());
        $this->assertSame(7, Transaction::count());
        $this->assertSame(2, TransactionAttachment::count());
    }

    public function test_seed_provides_lainnya_category_for_both_types(): void
    {
        $this->assertDatabaseHas('categories', [
            'name' => 'Lainnya',
            'type' => Category::TYPE_PEMASUKAN,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Lainnya',
            'type' => Category::TYPE_PENGELUARAN,
            'is_active' => true,
        ]);
    }

    public function test_seed_produces_expected_balance(): void
    {
        $this->assertSame(1250000.0, Transaction::balance());
    }

    public function test_seeded_users_have_expected_roles(): void
    {
        $bendahara = User::query()->where('email', 'bendahara@yakusa.test')->firstOrFail();
        $ketua = User::query()->where('email', 'ketua@yakusa.test')->firstOrFail();

        $this->assertTrue($bendahara->isBendahara());
        $this->assertTrue($ketua->isKetuaPengawas());
        $this->assertSame(Role::BENDAHARA, $bendahara->role->name);
        $this->assertSame(Role::KETUA_PENGAWAS, $ketua->role->name);
    }

    public function test_seeded_users_use_fictional_identities(): void
    {
        foreach (User::query()->get() as $user) {
            $this->assertStringEndsWith('Fiktif', $user->name);
            $this->assertStringEndsWith('@yakusa.test', $user->email);
        }
    }

    public function test_seed_writes_attachment_files_to_private_disk(): void
    {
        foreach (TransactionAttachment::query()->get() as $attachment) {
            Storage::disk('private')->assertExists(
                "attachments/{$attachment->transaction_id}/{$attachment->stored_name}",
            );
        }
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
