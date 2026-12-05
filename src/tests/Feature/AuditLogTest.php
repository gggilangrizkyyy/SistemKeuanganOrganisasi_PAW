<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionAuditLog;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function bendahara(): User
    {
        return User::factory()->bendahara()->create(['name' => 'Bendahara Uji']);
    }

    private function ketua(): User
    {
        return User::factory()->ketua()->create(['name' => 'Ketua Uji']);
    }

    private function category(string $type = Category::TYPE_PEMASUKAN): Category
    {
        $factory = $type === Category::TYPE_PEMASUKAN
            ? Category::factory()->income()
            : Category::factory()->expense();

        return $factory->create();
    }

    private function verifiedTransaction(User $creator, string $description = 'Iuran anggota Oktober'): Transaction
    {
        return Transaction::factory()->income()->verified()->create([
            'category_id' => $this->category()->id,
            'amount' => 200_000,
            'description' => $description,
            'created_by' => $creator->id,
        ]);
    }

    public function test_guest_is_redirected_from_audit_logs(): void
    {
        $this->get(route('audit-logs.index'))
            ->assertRedirect(route('login'));
    }

    public function test_bendahara_cannot_access_audit_logs(): void
    {
        $this->actingAs($this->bendahara())
            ->get(route('audit-logs.index'))
            ->assertForbidden();
    }

    public function test_ketua_can_view_audit_log_page(): void
    {
        $ketua = $this->ketua();
        $bendahara = $this->bendahara();
        $transaction = $this->verifiedTransaction($bendahara);

        TransactionAuditLog::query()->create([
            'transaction_id' => $transaction->id,
            'user_id' => $bendahara->id,
            'action' => TransactionAuditLog::ACTION_VERIFIED,
            'old_values' => ['status' => Transaction::STATUS_MENUNGGU_VERIFIKASI],
            'new_values' => ['status' => Transaction::STATUS_TERVERIFIKASI],
            'created_at' => '2026-12-01 09:00:00',
        ]);

        $this->actingAs($ketua)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Jejak Audit')
            ->assertSee('Log Perubahan')
            ->assertSee($transaction->description)
            ->assertSee('Bendahara Uji')
            ->assertSee('Diverifikasi')
            ->assertSee('Hanya baca')
            ->assertSee('auditDetail'.$transaction->auditLogs()->value('id'), false);
    }

    public function test_audit_page_shows_empty_state(): void
    {
        $this->actingAs($this->ketua())
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Belum ada jejak audit');
    }

    public function test_audit_logs_can_be_filtered_by_action_user_transaction_and_date(): void
    {
        $ketua = $this->ketua();
        $bendahara = $this->bendahara();
        $first = $this->verifiedTransaction($bendahara, 'Iuran anggota pertama');
        $second = $this->verifiedTransaction($bendahara, 'Sponsor kegiatan kedua');

        TransactionAuditLog::query()->create([
            'transaction_id' => $first->id,
            'user_id' => $bendahara->id,
            'action' => TransactionAuditLog::ACTION_UPDATED,
            'old_values' => ['amount' => '200000.00'],
            'new_values' => ['amount' => '250000.00'],
            'reason' => 'Koreksi nominal sesuai bukti.',
            'created_at' => '2026-12-01 09:00:00',
        ]);
        TransactionAuditLog::query()->create([
            'transaction_id' => $second->id,
            'user_id' => $ketua->id,
            'action' => TransactionAuditLog::ACTION_VERIFIED,
            'old_values' => ['status' => Transaction::STATUS_MENUNGGU_VERIFIKASI],
            'new_values' => ['status' => Transaction::STATUS_TERVERIFIKASI],
            'created_at' => '2026-12-05 10:00:00',
        ]);

        $this->actingAs($ketua)
            ->get(route('audit-logs.index', ['action' => TransactionAuditLog::ACTION_UPDATED]))
            ->assertOk()
            ->assertSee('Iuran anggota pertama')
            ->assertDontSee('Sponsor kegiatan kedua');

        $this->actingAs($ketua)
            ->get(route('audit-logs.index', ['user_id' => $bendahara->id]))
            ->assertOk()
            ->assertSee('Iuran anggota pertama')
            ->assertDontSee('Sponsor kegiatan kedua');

        $this->actingAs($ketua)
            ->get(route('audit-logs.index', ['transaction_id' => $second->id]))
            ->assertOk()
            ->assertSee('Sponsor kegiatan kedua')
            ->assertDontSee('Iuran anggota pertama');

        $this->actingAs($ketua)
            ->get(route('audit-logs.index', ['date_from' => '2026-12-02']))
            ->assertOk()
            ->assertSee('Sponsor kegiatan kedua')
            ->assertDontSee('Iuran anggota pertama');

        $this->actingAs($ketua)
            ->get(route('audit-logs.index', ['q' => 'Sponsor']))
            ->assertOk()
            ->assertSee('Sponsor kegiatan kedua')
            ->assertDontSee('Iuran anggota pertama');
    }

    public function test_invalid_audit_date_range_is_rejected(): void
    {
        $this->actingAs($this->ketua())
            ->from(route('audit-logs.index'))
            ->get(route('audit-logs.index', ['date_from' => '2026-12-31', 'date_to' => '2026-12-01']))
            ->assertRedirect(route('audit-logs.index'))
            ->assertSessionHasErrors('date_to');
    }

    public function test_tc17_editing_verified_without_reason_is_rejected_and_not_logged(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->verifiedTransaction($bendahara);

        $this->actingAs($bendahara)
            ->put(route('transactions.update', $transaction), [
                'type' => Transaction::TYPE_PEMASUKAN,
                'category_id' => $transaction->category_id,
                'amount' => 250_000,
                'transaction_date' => $transaction->transaction_date->toDateString(),
                'description' => $transaction->description,
            ])
            ->assertSessionHasErrors('reason');

        $transaction->refresh();

        $this->assertSame('200000.00', (string) $transaction->amount);
        $this->assertSame(Transaction::STATUS_TERVERIFIKASI, $transaction->status);
        $this->assertDatabaseCount('transaction_audit_logs', 0);
    }

    public function test_tc18_edit_verified_with_reason_records_old_and_new_values(): void
    {
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $transaction = $this->verifiedTransaction($bendahara);
        $reason = 'Nominal dikoreksi sesuai bukti transfer terbaru.';

        $this->actingAs($bendahara)
            ->put(route('transactions.update', $transaction), [
                'type' => Transaction::TYPE_PEMASUKAN,
                'category_id' => $transaction->category_id,
                'amount' => 250_000,
                'transaction_date' => $transaction->transaction_date->toDateString(),
                'description' => $transaction->description,
                'reason' => $reason,
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $transaction->status);
        $this->assertSame(0.0, Transaction::balance());

        $log = TransactionAuditLog::query()->sole();

        $this->assertSame(TransactionAuditLog::ACTION_UPDATED, $log->action);
        $this->assertSame($bendahara->id, $log->user_id);
        $this->assertSame($reason, $log->reason);
        $this->assertSame('200000.00', $log->old_values['amount']);
        $this->assertSame('250000.00', $log->new_values['amount']);
        $this->assertSame(Transaction::STATUS_TERVERIFIKASI, $log->old_values['status']);
        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $log->new_values['status']);
        $this->assertNotNull($log->created_at);

        // Ketua melihat detail lama → baru pada halaman audit.
        $this->actingAs($ketua)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Diubah')
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 250.000')
            ->assertSee($reason)
            ->assertSee('Bendahara Uji');
    }

    public function test_tc19_delete_verified_with_reason_is_audited(): void
    {
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $transaction = $this->verifiedTransaction($bendahara);
        $reason = 'Transaksi duplikat dengan catatan lain.';

        $this->actingAs($bendahara)
            ->delete(route('transactions.destroy', $transaction), ['reason' => $reason])
            ->assertRedirect(route('transactions.index'));

        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
        $this->assertSame(0.0, Transaction::balance());

        $log = TransactionAuditLog::query()->sole();

        $this->assertSame(TransactionAuditLog::ACTION_DELETED, $log->action);
        $this->assertSame($reason, $log->reason);
        $this->assertSame('200000.00', $log->old_values['amount']);

        // Tetap terlihat di halaman audit walau transaksi sudah soft delete.
        $this->actingAs($ketua)
            ->get(route('audit-logs.index', ['q' => $transaction->description]))
            ->assertOk()
            ->assertSee($transaction->description)
            ->assertSee('Dihapus')
            ->assertSee($reason);
    }

    public function test_observer_records_submit_verify_and_reject_actions(): void
    {
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $service = app(TransactionService::class);
        $category = $this->category();

        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);
        $transaction->attachments()->create([
            'original_name' => 'bukti.pdf',
            'stored_name' => Str::uuid()->toString().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'uploaded_by' => $bendahara->id,
        ]);

        $service->submit($transaction->fresh(), $bendahara);
        $service->verify($transaction->fresh(), $ketua);

        $second = Transaction::factory()->income()->pending()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);
        $service->reject($second, $ketua, 'Bukti tidak terbaca dengan jelas.');

        $actions = TransactionAuditLog::query()->orderBy('id')->pluck('action')->all();

        $this->assertSame([
            TransactionAuditLog::ACTION_SUBMITTED,
            TransactionAuditLog::ACTION_VERIFIED,
            TransactionAuditLog::ACTION_REJECTED,
        ], $actions);
    }

    public function test_direct_model_change_without_audit_context_is_not_logged(): void
    {
        $transaction = $this->verifiedTransaction($this->bendahara());

        // Seeder/import yang tidak menandai pelaku tidak boleh mengotori jejak audit.
        $transaction->update(['amount' => 300_000]);

        $this->assertDatabaseCount('transaction_audit_logs', 0);
    }

    public function test_audit_logs_have_no_update_or_delete_routes(): void
    {
        foreach (['audit-logs.update', 'audit-logs.destroy', 'audit-logs.edit', 'audit-logs.create', 'audit-logs.store'] as $name) {
            $this->assertFalse(Route::has($name), "Route {$name} tidak boleh tersedia.");
        }

        $this->actingAs($this->ketua())
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertDontSee('Hapus Log')
            ->assertDontSee('Ubah Log');
    }
}
