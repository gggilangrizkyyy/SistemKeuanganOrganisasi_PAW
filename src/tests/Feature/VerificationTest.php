<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\TransactionAuditLog;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VerificationTest extends TestCase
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

    private function pendingTransaction(?User $creator = null): Transaction
    {
        $creator ??= $this->bendahara();

        return Transaction::factory()->income()->pending()->create([
            'created_by' => $creator->id,
            'description' => 'Iuran anggota bulan ini',
        ]);
    }

    private function attach(Transaction $transaction, ?User $uploader = null): TransactionAttachment
    {
        return TransactionAttachment::query()->create([
            'transaction_id' => $transaction->id,
            'original_name' => 'bukti-transfer.pdf',
            'stored_name' => Str::uuid()->toString().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'uploaded_by' => $uploader?->id ?? $transaction->created_by,
        ]);
    }

    public function test_ketua_can_view_verification_queue(): void
    {
        $ketua = $this->ketua();
        $first = $this->pendingTransaction();
        $second = $this->pendingTransaction();
        $draft = Transaction::factory()->income()->create([
            'created_by' => $this->bendahara()->id,
            'description' => 'Transaksi masih draft',
        ]);

        $this->actingAs($ketua)
            ->get(route('verifications.index'))
            ->assertOk()
            ->assertSee('Antrean Menunggu Verifikasi')
            ->assertSee($first->description)
            ->assertSee($second->description)
            ->assertSee('2 menunggu')
            ->assertDontSee($draft->description);
    }

    public function test_verification_queue_shows_empty_state(): void
    {
        $this->actingAs($this->ketua())
            ->get(route('verifications.index'))
            ->assertOk()
            ->assertSee('Antrean verifikasi kosong')
            ->assertSee('0 menunggu');
    }

    public function test_bendahara_cannot_view_verification_queue(): void
    {
        $this->actingAs($this->bendahara())
            ->get(route('verifications.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_verification_queue(): void
    {
        $this->get(route('verifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_ketua_can_approve_pending_transaction(): void
    {
        $ketua = $this->ketua();
        $transaction = $this->pendingTransaction();

        $this->actingAs($ketua)
            ->post(route('verifications.approve', $transaction))
            ->assertRedirect(route('verifications.index'))
            ->assertSessionHas('status');

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_TERVERIFIKASI, $transaction->status);
        $this->assertSame($ketua->id, $transaction->verified_by);
        $this->assertNotNull($transaction->verified_at);

        $log = TransactionAuditLog::query()->sole();
        $this->assertSame(TransactionAuditLog::ACTION_VERIFIED, $log->action);
        $this->assertSame($ketua->id, $log->user_id);
        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $log->old_values['status']);
        $this->assertSame(Transaction::STATUS_TERVERIFIKASI, $log->new_values['status']);
    }

    public function test_approve_requires_pending_status(): void
    {
        $ketua = $this->ketua();
        $draft = Transaction::factory()->income()->create([
            'created_by' => $this->bendahara()->id,
        ]);

        $this->actingAs($ketua)
            ->post(route('verifications.approve', $draft))
            ->assertForbidden();

        $this->assertSame(Transaction::STATUS_DRAFT, $draft->fresh()->status);
        $this->assertDatabaseCount('transaction_audit_logs', 0);
    }

    public function test_second_approval_is_rejected_after_status_changed(): void
    {
        $ketua = $this->ketua();
        $transaction = $this->pendingTransaction();
        $service = app(TransactionService::class);

        $service->verify($transaction, $ketua);

        $this->actingAs($ketua)
            ->post(route('verifications.approve', $transaction))
            ->assertForbidden();

        $this->assertSame(Transaction::STATUS_TERVERIFIKASI, $transaction->fresh()->status);
    }

    public function test_service_rejects_double_approval_with_stale_instance(): void
    {
        $ketua = $this->ketua();
        $transaction = $this->pendingTransaction();
        $service = app(TransactionService::class);

        $service->verify($transaction, $ketua);

        $this->expectException(ValidationException::class);

        // Instance lama masih berpikir statusnya menunggu verifikasi.
        $service->verify($transaction, $ketua);
    }

    public function test_ketua_can_reject_with_reason(): void
    {
        $ketua = $this->ketua();
        $transaction = $this->pendingTransaction();
        $reason = 'Nominal tidak sesuai dengan bukti transfer yang dilampirkan.';

        $this->actingAs($ketua)
            ->post(route('verifications.reject', $transaction), ['reason' => $reason])
            ->assertRedirect(route('verifications.index'))
            ->assertSessionHas('status');

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_DITOLAK, $transaction->status);
        $this->assertSame($reason, $transaction->rejection_reason);
        $this->assertNull($transaction->verified_by);
        $this->assertNull($transaction->verified_at);

        $log = TransactionAuditLog::query()->sole();
        $this->assertSame(TransactionAuditLog::ACTION_REJECTED, $log->action);
        $this->assertSame($reason, $log->reason);
        $this->assertSame(Transaction::STATUS_DITOLAK, $log->new_values['status']);
    }

    public function test_reject_requires_reason_of_at_least_10_characters(): void
    {
        $ketua = $this->ketua();
        $transaction = $this->pendingTransaction();

        foreach (['', 'pendek'] as $invalidReason) {
            $this->actingAs($ketua)
                ->post(route('verifications.reject', $transaction), ['reason' => $invalidReason])
                ->assertSessionHasErrors(['reason']);
        }

        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->rejection_reason);
    }

    public function test_bendahara_cannot_approve_or_reject(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->pendingTransaction($bendahara);

        $this->actingAs($bendahara)
            ->post(route('verifications.approve', $transaction))
            ->assertForbidden();

        $this->actingAs($bendahara)
            ->post(route('verifications.reject', $transaction), [
                'reason' => 'Alasan dari bendahara tidak boleh diproses.',
            ])
            ->assertForbidden();

        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $transaction->fresh()->status);
    }

    public function test_show_page_displays_verification_actions_for_ketua(): void
    {
        $ketua = $this->ketua();
        $transaction = $this->pendingTransaction();
        $this->attach($transaction);

        $this->actingAs($ketua)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Keputusan Verifikasi')
            ->assertSee('Setujui Transaksi')
            ->assertSee('Tolak Transaksi')
            ->assertSee('rejectTransactionModal', false);
    }

    public function test_show_page_hides_verification_actions_from_bendahara(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->pendingTransaction($bendahara);
        $this->attach($transaction, $bendahara);

        $this->actingAs($bendahara)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertDontSee('Setujui Transaksi')
            ->assertDontSee('Tolak Transaksi')
            ->assertSee('Menunggu keputusan Ketua/Pengawas');
    }

    public function test_rejected_transaction_shows_reason_and_resubmit_action(): void
    {
        $bendahara = $this->bendahara();
        $transaction = Transaction::factory()->expense()->rejected('Bukti buram dan tidak terbaca.')->create([
            'created_by' => $bendahara->id,
            'description' => 'Konsumsi rapat pengurus',
        ]);
        $this->attach($transaction, $bendahara);

        $this->actingAs($bendahara)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Transaksi ditolak.')
            ->assertSee('Bukti buram dan tidak terbaca.')
            ->assertSee('Ubah Transaksi')
            ->assertSee('Ajukan Verifikasi');

        $this->actingAs($bendahara)
            ->post(route('transactions.submit', $transaction))
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_MENUNGGU_VERIFIKASI, $transaction->status);
        $this->assertNull($transaction->rejection_reason);
    }

    public function test_submit_without_attachment_is_rejected(): void
    {
        $bendahara = $this->bendahara();
        $transaction = Transaction::factory()->income()->create([
            'category_id' => Category::factory()->income()->create()->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->post(route('transactions.submit', $transaction))
            ->assertSessionHasErrors(['attachments']);

        $this->assertSame(Transaction::STATUS_DRAFT, $transaction->fresh()->status);
    }
}
