<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\TransactionAuditLog;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TransactionManagementTest extends TestCase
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

    private function category(string $type, string $name, bool $active = true): Category
    {
        $factory = $type === Category::TYPE_PEMASUKAN
            ? Category::factory()->income()
            : Category::factory()->expense();

        return $factory->create([
            'name' => $name,
            'is_active' => $active,
            'created_by' => $this->bendahara()->id,
        ]);
    }

    private function attach(Transaction $transaction, ?User $uploader = null): TransactionAttachment
    {
        return TransactionAttachment::query()->create([
            'transaction_id' => $transaction->id,
            'original_name' => 'bukti-transfer.pdf',
            'stored_name' => Str::uuid()->toString(),
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'uploaded_by' => $uploader?->id ?? $transaction->created_by,
        ]);
    }

    public function test_bendahara_can_view_transaction_index_with_data(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'description' => 'Iuran Anggota Oktober',
        ]);

        $this->actingAs($bendahara)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Daftar Transaksi')
            ->assertSee('Iuran Anggota Oktober')
            ->assertSee('Tambah Pemasukan')
            ->assertSee('Tambah Pengeluaran');
    }

    public function test_ketua_sees_read_only_transaction_list(): void
    {
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $category = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');

        Transaction::factory()->expense()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($ketua)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Daftar Transaksi')
            ->assertDontSee('Tambah Pemasukan')
            ->assertDontSee('Tambah Pengeluaran')
            ->assertDontSee(route('transactions.edit', Transaction::query()->sole()), false);
    }

    public function test_create_form_only_lists_active_categories_of_the_same_type(): void
    {
        $bendahara = $this->bendahara();
        $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $this->category(Category::TYPE_PEMASUKAN, 'Sponsor Lama', false);
        $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');

        $this->actingAs($bendahara)
            ->get(route('transactions.create', ['type' => Category::TYPE_PEMASUKAN]))
            ->assertOk()
            ->assertSee('Tambah Pemasukan')
            ->assertSee('Iuran Anggota')
            ->assertDontSee('Sponsor Lama')
            ->assertDontSee('Konsumsi Acara');

        $this->actingAs($bendahara)
            ->get(route('transactions.create', ['type' => Category::TYPE_PENGELUARAN]))
            ->assertOk()
            ->assertSee('Tambah Pengeluaran')
            ->assertSee('Konsumsi Acara')
            ->assertDontSee('Iuran Anggota');
    }

    public function test_bendahara_can_store_income_as_draft_without_affecting_balance(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        $response = $this->actingAs($bendahara)->post(route('transactions.store'), [
            'type' => Category::TYPE_PEMASUKAN,
            'category_id' => $category->id,
            'amount' => 500000,
            'transaction_date' => now()->toDateString(),
            'description' => 'Iuran anggota bulan ini',
        ]);

        $transaction = Transaction::query()->sole();

        $response->assertRedirect(route('transactions.show', $transaction));
        $response->assertSessionHas('status');

        $this->assertSame(Transaction::STATUS_DRAFT, $transaction->status);
        $this->assertSame($bendahara->id, $transaction->created_by);
        $this->assertSame(0.0, Transaction::balance());
    }

    public function test_amount_must_be_positive(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        foreach ([0, -500] as $amount) {
            $this->actingAs($bendahara)
                ->post(route('transactions.store'), [
                    'type' => Category::TYPE_PEMASUKAN,
                    'category_id' => $category->id,
                    'amount' => $amount,
                    'transaction_date' => now()->toDateString(),
                    'description' => 'Nominal tidak valid',
                ])
                ->assertSessionHasErrors(['amount']);
        }

        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_amount_must_be_numeric(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        $this->actingAs($bendahara)
            ->post(route('transactions.store'), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 'lima ratus ribu',
                'transaction_date' => now()->toDateString(),
                'description' => 'Nominal bukan angka',
            ])
            ->assertSessionHasErrors(['amount']);

        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_category_type_must_match_transaction_type(): void
    {
        $bendahara = $this->bendahara();
        $expenseCategory = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');

        $this->actingAs($bendahara)
            ->post(route('transactions.store'), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $expenseCategory->id,
                'amount' => 250000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Pemasukan dengan kategori pengeluaran',
            ])
            ->assertSessionHasErrors(['category_id']);

        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_inactive_category_cannot_be_used_for_new_transaction(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Sponsor Lama', false);

        $this->actingAs($bendahara)
            ->post(route('transactions.store'), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 100000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Kategori nonaktif',
            ])
            ->assertSessionHasErrors(['category_id']);
    }

    public function test_transaction_date_cannot_be_in_the_future(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        $this->actingAs($bendahara)
            ->post(route('transactions.store'), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 500000,
                'transaction_date' => now()->addDay()->toDateString(),
                'description' => 'Tanggal masa depan',
            ])
            ->assertSessionHasErrors(['transaction_date']);

        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_description_is_required_and_limited(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        $this->actingAs($bendahara)
            ->post(route('transactions.store'), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 500000,
                'transaction_date' => now()->toDateString(),
                'description' => '',
            ])
            ->assertSessionHasErrors(['description']);

        $this->actingAs($bendahara)
            ->post(route('transactions.store'), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 500000,
                'transaction_date' => now()->toDateString(),
                'description' => str_repeat('a', 256),
            ])
            ->assertSessionHasErrors(['description']);

        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_bendahara_can_store_expense_as_draft(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');

        $this->actingAs($bendahara)
            ->post(route('transactions.store'), [
                'type' => Category::TYPE_PENGELUARAN,
                'category_id' => $category->id,
                'amount' => 175000.5,
                'transaction_date' => now()->subDay()->toDateString(),
                'description' => 'Konsumsi rapat pengurus',
            ])
            ->assertRedirect();

        $transaction = Transaction::query()->sole();

        $this->assertSame(Transaction::STATUS_DRAFT, $transaction->status);
        $this->assertSame(Transaction::TYPE_PENGELUARAN, $transaction->type);
        $this->assertSame('175000.50', $transaction->amount);
        $this->assertSame(0.0, Transaction::balance());
    }

    public function test_edit_draft_updates_data_and_keeps_draft_status(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'amount' => 100000,
            'description' => 'Deskripsi lama',
        ]);

        $this->actingAs($bendahara)
            ->put(route('transactions.update', $transaction), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 125000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Deskripsi baru',
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();

        $this->assertSame('125000.00', $transaction->amount);
        $this->assertSame('Deskripsi baru', $transaction->description);
        $this->assertSame(Transaction::STATUS_DRAFT, $transaction->status);
        $this->assertSame(0, $transaction->auditLogs()->count());
    }

    public function test_edit_rejected_returns_to_draft_and_clears_rejection_reason(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->rejected()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->put(route('transactions.update', $transaction), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 200000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Diperbaiki setelah ditolak',
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_DRAFT, $transaction->status);
        $this->assertNull($transaction->rejection_reason);
    }

    public function test_edit_verified_requires_reason(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->verified()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'amount' => 200000,
        ]);

        $this->actingAs($bendahara)
            ->put(route('transactions.update', $transaction), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 250000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Nominal dikoreksi',
            ])
            ->assertSessionHasErrors(['reason']);

        $transaction->refresh();

        $this->assertSame('200000.00', $transaction->amount);
        $this->assertSame(Transaction::STATUS_TERVERIFIKASI, $transaction->status);
        $this->assertSame(0, $transaction->auditLogs()->count());
    }

    public function test_edit_verified_with_reason_resets_status_and_writes_audit(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->verified()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'amount' => 200000,
            'transaction_date' => now()->subWeek()->toDateString(),
        ]);

        $this->assertSame(200000.0, Transaction::balance());

        $reason = 'Nominal salah input, seharusnya 250000.';

        $this->actingAs($bendahara)
            ->put(route('transactions.update', $transaction), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 250000,
                'transaction_date' => $transaction->transaction_date->toDateString(),
                'description' => $transaction->description,
                'reason' => $reason,
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $transaction->status);
        $this->assertNull($transaction->verified_by);
        $this->assertNull($transaction->verified_at);
        $this->assertSame(0.0, Transaction::balance());

        $log = $transaction->auditLogs()->sole();

        $this->assertSame(TransactionAuditLog::ACTION_UPDATED, $log->action);
        $this->assertSame($bendahara->id, $log->user_id);
        $this->assertSame($reason, $log->reason);
        $this->assertSame('200000.00', $log->old_values['amount']);
        $this->assertSame('250000.00', $log->new_values['amount']);
        $this->assertSame(Transaction::STATUS_TERVERIFIKASI, $log->old_values['status']);
        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $log->new_values['status']);
    }

    public function test_pending_transaction_cannot_be_edited_or_deleted(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->pending()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('transactions.edit', $transaction))
            ->assertForbidden();

        $this->actingAs($bendahara)
            ->put(route('transactions.update', $transaction), [
                'type' => Category::TYPE_PEMASUKAN,
                'category_id' => $category->id,
                'amount' => 300000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Percobaan ubah',
            ])
            ->assertForbidden();

        $this->actingAs($bendahara)
            ->delete(route('transactions.destroy', $transaction))
            ->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'deleted_at' => null,
        ]);
    }

    public function test_edit_form_locks_transaction_type_and_prefills_values(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');
        $transaction = Transaction::factory()->expense()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'description' => 'Konsumsi rapat',
        ]);

        $this->actingAs($bendahara)
            ->get(route('transactions.edit', $transaction))
            ->assertOk()
            ->assertSee('Ubah Pengeluaran')
            ->assertSee('Jenis transaksi tidak dapat diubah.')
            ->assertSee('value="pengeluaran"', false)
            ->assertSee('Konsumsi rapat')
            ->assertSee('Konsumsi Acara');
    }

    public function test_draft_can_be_soft_deleted(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->delete(route('transactions.destroy', $transaction))
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
    }

    public function test_verified_transaction_delete_requires_reason(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->verified()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'amount' => 150000,
        ]);

        $this->actingAs($bendahara)
            ->delete(route('transactions.destroy', $transaction))
            ->assertSessionHasErrors(['reason']);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'deleted_at' => null,
        ]);
    }

    public function test_verified_transaction_delete_with_reason_is_audited(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->verified()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'amount' => 150000,
        ]);

        $reason = 'Transaksi duplikat dengan catatan lain.';

        $this->actingAs($bendahara)
            ->delete(route('transactions.destroy', $transaction), ['reason' => $reason])
            ->assertRedirect(route('transactions.index'));

        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
        $this->assertSame(0.0, Transaction::balance());

        $log = TransactionAuditLog::query()->sole();

        $this->assertSame(TransactionAuditLog::ACTION_DELETED, $log->action);
        $this->assertSame($transaction->id, $log->transaction_id);
        $this->assertSame($reason, $log->reason);
        $this->assertSame('150000.00', $log->old_values['amount']);
    }

    public function test_submit_requires_at_least_one_attachment(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->post(route('transactions.submit', $transaction))
            ->assertSessionHasErrors(['attachments']);

        $this->assertSame(Transaction::STATUS_DRAFT, $transaction->fresh()->status);
    }

    public function test_submit_moves_draft_to_pending_and_is_audited(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);
        $this->attach($transaction, $bendahara);

        $this->actingAs($bendahara)
            ->post(route('transactions.submit', $transaction))
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $transaction->status);

        $log = $transaction->auditLogs()->sole();

        $this->assertSame(TransactionAuditLog::ACTION_SUBMITTED, $log->action);
        $this->assertSame(Transaction::STATUS_DRAFT, $log->old_values['status']);
        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $log->new_values['status']);
    }

    public function test_resubmitting_rejected_transaction_clears_rejection_reason(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->rejected()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);
        $this->attach($transaction, $bendahara);

        $this->actingAs($bendahara)
            ->post(route('transactions.submit', $transaction))
            ->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $transaction->status);
        $this->assertNull($transaction->rejection_reason);
    }

    public function test_status_transition_guard_rejects_invalid_service_calls(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $service = app(TransactionService::class);

        $pending = Transaction::factory()->income()->pending()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        try {
            $service->update($pending, $bendahara, [
                'category_id' => $category->id,
                'type' => Category::TYPE_PEMASUKAN,
                'amount' => 100000,
                'transaction_date' => now()->toDateString(),
                'description' => 'Transisi tidak valid',
            ]);

            $this->fail('Transisi dari menunggu verifikasi seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $verified = Transaction::factory()->income()->verified()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        try {
            $service->submit($verified, $bendahara);

            $this->fail('Transaksi terverifikasi tidak boleh diajukan ulang tanpa proses edit.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }
    }

    public function test_ketua_is_forbidden_from_every_transaction_write_route(): void
    {
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($ketua);

        $this->get(route('transactions.create'))->assertForbidden();
        $this->post(route('transactions.store'), [
            'type' => Category::TYPE_PEMASUKAN,
            'category_id' => $category->id,
            'amount' => 100000,
            'transaction_date' => now()->toDateString(),
            'description' => 'Percobaan Ketua',
        ])->assertForbidden();
        $this->get(route('transactions.edit', $transaction))->assertForbidden();
        $this->put(route('transactions.update', $transaction), [
            'type' => Category::TYPE_PEMASUKAN,
            'category_id' => $category->id,
            'amount' => 100000,
            'transaction_date' => now()->toDateString(),
            'description' => 'Percobaan Ketua',
        ])->assertForbidden();
        $this->delete(route('transactions.destroy', $transaction))->assertForbidden();
        $this->post(route('transactions.submit', $transaction))->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'amount' => $transaction->amount,
        ]);
    }

    public function test_guest_is_redirected_from_transaction_routes(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->get(route('transactions.index'))->assertRedirect(route('login'));
        $this->get(route('transactions.show', $transaction))->assertRedirect(route('login'));
        $this->get(route('transactions.create'))->assertRedirect(route('login'));
    }

    public function test_filters_by_period_type_status_category_and_search(): void
    {
        $bendahara = $this->bendahara();
        $income = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $expense = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Rapat');

        $octoberIncome = Transaction::factory()->income()->verified()->create([
            'category_id' => $income->id,
            'created_by' => $bendahara->id,
            'transaction_date' => '2026-10-01',
            'description' => 'Iuran Anggota Oktober',
        ]);

        $octoberExpense = Transaction::factory()->expense()->create([
            'category_id' => $expense->id,
            'created_by' => $bendahara->id,
            'transaction_date' => '2026-10-15',
            'description' => 'Konsumsi Rapat Oktober',
        ]);

        $novemberRejected = Transaction::factory()->income()->rejected()->create([
            'category_id' => $income->id,
            'created_by' => $bendahara->id,
            'transaction_date' => '2026-11-01',
            'description' => 'Sponsor November',
        ]);

        $this->actingAs($bendahara);

        $this->get(route('transactions.index', ['q' => 'Oktober']))
            ->assertOk()
            ->assertSee($octoberIncome->description)
            ->assertSee($octoberExpense->description)
            ->assertDontSee($novemberRejected->description);

        $this->get(route('transactions.index', ['type' => Transaction::TYPE_PENGELUARAN]))
            ->assertSee($octoberExpense->description)
            ->assertDontSee($octoberIncome->description);

        $this->get(route('transactions.index', ['status' => Transaction::STATUS_TERVERIFIKASI]))
            ->assertSee($octoberIncome->description)
            ->assertDontSee($octoberExpense->description);

        $this->get(route('transactions.index', ['category_id' => $expense->id]))
            ->assertSee($octoberExpense->description)
            ->assertDontSee($octoberIncome->description);

        $this->get(route('transactions.index', [
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-31',
        ]))
            ->assertSee($octoberIncome->description)
            ->assertSee($octoberExpense->description)
            ->assertDontSee($novemberRejected->description);

        // Batas atas saja tetap valid tanpa tanggal awal.
        $this->get(route('transactions.index', ['date_to' => '2026-10-31']))
            ->assertOk()
            ->assertSee($octoberIncome->description)
            ->assertDontSee($novemberRejected->description);

        $this->get(route('transactions.index', [
            'type' => Transaction::TYPE_PEMASUKAN,
            'status' => Transaction::STATUS_DITOLAK,
        ]))
            ->assertSee($novemberRejected->description)
            ->assertDontSee($octoberIncome->description);
    }

    public function test_search_input_is_treated_as_plain_text(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $injection = "' OR 1=1 --";

        Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'description' => 'Catatan '.$injection,
            'transaction_date' => '2026-10-02',
        ]);

        Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'description' => 'Catatan biasa lainnya',
            'transaction_date' => '2026-10-03',
        ]);

        $response = $this->actingAs($bendahara)
            ->get(route('transactions.index', ['q' => $injection]))
            ->assertOk();

        $response->assertSee('Catatan '.$injection);
        $response->assertDontSee('Catatan biasa lainnya');
        $this->assertSame(1, $response->viewData('transactions')->total());
    }

    public function test_pagination_uses_15_rows_and_keeps_query_string(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        Transaction::factory()->income()->count(20)->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'description' => 'Uji Halaman',
            'transaction_date' => '2026-10-05',
        ]);

        $response = $this->actingAs($bendahara)
            ->get(route('transactions.index', ['q' => 'Uji Halaman']))
            ->assertOk();

        $response->assertViewHas('transactions', function ($transactions) {
            return $transactions->count() === 15
                && $transactions->total() === 20
                && $transactions->perPage() === 15;
        });

        $response->assertSee('q=Uji', false);
        $response->assertSee('page=2', false);
    }

    public function test_empty_state_message_depends_on_active_filters(): void
    {
        $bendahara = $this->bendahara();

        $this->actingAs($bendahara)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Belum ada transaksi pada periode ini');

        $this->actingAs($bendahara)
            ->get(route('transactions.index', ['q' => 'tidak-ada']))
            ->assertOk()
            ->assertSee('Data tidak ditemukan');
    }

    public function test_index_avoids_n_plus_one_queries(): void
    {
        $bendahara = $this->bendahara();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');

        Transaction::factory()->income()->count(12)->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'transaction_date' => '2026-10-05',
        ]);

        $this->actingAs($bendahara);

        DB::enableQueryLog();
        $this->get(route('transactions.index'))->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(15, $queries, "Daftar transaksi menjalankan {$queries} query.");
    }

    public function test_show_page_displays_detail_and_attachments(): void
    {
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $category = $this->category(Category::TYPE_PENGELUARAN, 'Konsumsi Acara');
        $transaction = Transaction::factory()->expense()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
            'description' => 'Konsumsi rapat pengurus',
        ]);
        $this->attach($transaction, $bendahara);

        $this->actingAs($ketua)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Konsumsi rapat pengurus')
            ->assertSee('Konsumsi Acara')
            ->assertSee('bukti-transfer.pdf')
            ->assertSee('1 berkas')
            ->assertDontSee('Ubah Transaksi')
            ->assertDontSee('Hapus Transaksi');
    }

    public function test_audit_history_is_only_visible_to_ketua(): void
    {
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $category = $this->category(Category::TYPE_PEMASUKAN, 'Iuran Anggota');
        $transaction = Transaction::factory()->income()->verified()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $transaction->auditLogs()->create([
            'user_id' => $bendahara->id,
            'action' => TransactionAuditLog::ACTION_UPDATED,
            'old_values' => ['amount' => '100000.00', 'status' => Transaction::STATUS_TERVERIFIKASI],
            'new_values' => ['amount' => '120000.00', 'status' => Transaction::STATUS_MENUNGGU_VERIFIKASI],
            'reason' => 'Koreksi nominal dari bendahara.',
        ]);

        $this->actingAs($ketua)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Riwayat Perubahan')
            ->assertSee('Koreksi nominal dari bendahara.')
            ->assertSee('Nominal: Rp 100.000 → Rp 120.000');

        $this->actingAs($bendahara)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertDontSee('Riwayat Perubahan');
    }
}
