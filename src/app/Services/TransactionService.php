<?php

namespace App\Services;

use App\Models\Transaction;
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

        if ($requiresReason) {
            $transaction->withAudit($user, $reason);
        }

        $transaction->save();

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

        // Observer mencatat aksi "deleted" hanya untuk transaksi terverifikasi.
        $transaction->withAudit($user, $reason);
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

        $transaction->withAudit($user);

        $transaction->update([
            'status' => Transaction::STATUS_MENUNGGU_VERIFIKASI,
            'rejection_reason' => null,
        ]);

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

            $locked->withAudit($user);

            $locked->update([
                'status' => Transaction::STATUS_TERVERIFIKASI,
                'verified_by' => $user->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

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

            $locked->withAudit($user, trim((string) $reason));

            $locked->update([
                'status' => Transaction::STATUS_DITOLAK,
                'rejection_reason' => trim((string) $reason),
                'verified_by' => null,
                'verified_at' => null,
            ]);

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
