<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu pintu perubahan status dan data transaksi (BR-03, BR-05, BR-09, BR-11, BR-12).
 * Controller dan request hanya memvalidasi input; keputusan transisi ada di sini.
 */
class TransactionService
{
    /**
     * Transaksi baru selalu draft dan belum memengaruhi saldo (AC-02.1).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Transaction
    {
        return Transaction::query()->create([
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'],
            'status' => Transaction::STATUS_DRAFT,
            'created_by' => $user->id,
        ]);
    }

    /**
     * Draft/ditolak bebas diubah (kembali draft). Terverifikasi wajib alasan,
     * dicatat di audit log, dan kembali menunggu verifikasi (BR-05).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Transaction $transaction, User $user, array $data, ?string $reason = null): Transaction
    {
        $status = $transaction->status;

        if (! in_array($status, [Transaction::STATUS_DRAFT, Transaction::STATUS_DITOLAK, Transaction::STATUS_TERVERIFIKASI], true)) {
            throw $this->invalidTransition($transaction, 'diubah');
        }

        $requiresReason = $status === Transaction::STATUS_TERVERIFIKASI;

        if ($requiresReason) {
            $this->ensureReason($reason, 'Alasan perubahan wajib diisi minimal 10 karakter untuk transaksi terverifikasi.');
        }

        $before = $transaction->auditSnapshot();

        $transaction->fill([
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'],
        ]);

        if ($requiresReason) {
            $transaction->status = Transaction::STATUS_MENUNGGU_VERIFIKASI;
            $transaction->verified_by = null;
            $transaction->verified_at = null;
        } else {
            $transaction->status = Transaction::STATUS_DRAFT;
        }

        $transaction->rejection_reason = null;
        $transaction->save();

        if ($requiresReason) {
            $this->recordAudit($transaction, $user, TransactionAuditLog::ACTION_UPDATED, $before, $reason);
        }

        return $transaction->refresh();
    }

    /**
     * Soft delete; transaksi terverifikasi wajib alasan dan tercatat di audit (BR-11).
     */
    public function delete(Transaction $transaction, User $user, ?string $reason = null): void
    {
        if ($transaction->status === Transaction::STATUS_MENUNGGU_VERIFIKASI) {
            throw $this->invalidTransition($transaction, 'dihapus');
        }

        $wasVerified = $transaction->status === Transaction::STATUS_TERVERIFIKASI;

        if ($wasVerified) {
            $this->ensureReason($reason, 'Alasan penghapusan wajib diisi minimal 10 karakter untuk transaksi terverifikasi.');
        }

        if ($wasVerified) {
            $this->recordAudit(
                $transaction,
                $user,
                TransactionAuditLog::ACTION_DELETED,
                $transaction->auditSnapshot(),
                $reason,
            );
        }

        $transaction->delete();
    }

    /**
     * Ajukan verifikasi: hanya draft/ditolak, wajib minimal satu bukti (BR-09).
     */
    public function submit(Transaction $transaction, User $user): Transaction
    {
        if (! in_array($transaction->status, [Transaction::STATUS_DRAFT, Transaction::STATUS_DITOLAK], true)) {
            throw $this->invalidTransition($transaction, 'diajukan untuk verifikasi');
        }

        if (! $transaction->attachments()->exists()) {
            throw ValidationException::withMessages([
                'attachments' => 'Tambahkan minimal 1 bukti transaksi sebelum mengajukan verifikasi.',
            ]);
        }

        $before = $transaction->auditSnapshot();

        $transaction->update([
            'status' => Transaction::STATUS_MENUNGGU_VERIFIKASI,
            'rejection_reason' => null,
        ]);

        $this->recordAudit($transaction, $user, TransactionAuditLog::ACTION_SUBMITTED, $before);

        return $transaction->refresh();
    }

    /**
     * Setujui transaksi yang menunggu verifikasi (AC-05.1).
     * Baris dikunci ulang di dalam transaksi DB agar dua permintaan bersamaan
     * tidak sama-sama berhasil (BR-03).
     */
    public function verify(Transaction $transaction, User $user): Transaction
    {
        return DB::transaction(function () use ($transaction, $user): Transaction {
            $locked = $this->lockPending($transaction, 'diverifikasi');
            $before = $locked->auditSnapshot();

            $locked->update([
                'status' => Transaction::STATUS_TERVERIFIKASI,
                'verified_by' => $user->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->recordAudit($locked, $user, TransactionAuditLog::ACTION_VERIFIED, $before);

            return $locked->refresh();
        });
    }

    /**
     * Tolak transaksi yang menunggu verifikasi dengan alasan ≥ 10 karakter (BR-08).
     */
    public function reject(Transaction $transaction, User $user, ?string $reason): Transaction
    {
        $this->ensureReason($reason, 'Alasan penolakan wajib diisi minimal 10 karakter.');

        return DB::transaction(function () use ($transaction, $user, $reason): Transaction {
            $locked = $this->lockPending($transaction, 'ditolak');
            $before = $locked->auditSnapshot();

            $locked->update([
                'status' => Transaction::STATUS_DITOLAK,
                'rejection_reason' => trim((string) $reason),
                'verified_by' => null,
                'verified_at' => null,
            ]);

            $this->recordAudit($locked, $user, TransactionAuditLog::ACTION_REJECTED, $before, trim((string) $reason));

            return $locked->refresh();
        });
    }

    /**
     * Ambil ulang baris dengan lock lalu pastikan masih menunggu verifikasi.
     */
    private function lockPending(Transaction $transaction, string $action): Transaction
    {
        $locked = Transaction::query()
            ->whereKey($transaction->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== Transaction::STATUS_MENUNGGU_VERIFIKASI) {
            throw $this->invalidTransition($locked, $action);
        }

        return $locked;
    }

    /**
     * @param  array<string, mixed>  $before
     */
    private function recordAudit(
        Transaction $transaction,
        User $user,
        string $action,
        array $before,
        ?string $reason = null,
    ): void {
        $transaction->auditLogs()->create([
            'user_id' => $user->id,
            'action' => $action,
            'old_values' => $before,
            'new_values' => $transaction->auditSnapshot(),
            'reason' => $reason,
        ]);
    }

    private function ensureReason(?string $reason, string $message): void
    {
        if (mb_strlen(trim((string) $reason)) < 10) {
            throw ValidationException::withMessages(['reason' => $message]);
        }
    }

    private function invalidTransition(Transaction $transaction, string $action): ValidationException
    {
        $label = Transaction::statusLabels()[$transaction->status] ?? $transaction->status;

        return ValidationException::withMessages([
            'status' => "Transaksi berstatus {$label} tidak dapat {$action}.",
        ]);
    }
}
