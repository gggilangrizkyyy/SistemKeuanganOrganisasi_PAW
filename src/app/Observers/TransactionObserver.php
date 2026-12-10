<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Models\TransactionAuditLog;

/**
 * Menulis jejak audit otomatis saat transaksi berubah (FR-11).
 *
 * Pelaku dan alasan tidak dibaca dari request di dalam Observer, melainkan
 * dari atribut sementara model ($auditUser / $auditReason) yang diisi oleh
 * TransactionService sebelum save(). Dengan begitu logika bisnis tetap satu
 * pintu dan Observer tidak bergantung pada konteks HTTP.
 */
class TransactionObserver
{
    public function updating(Transaction $transaction): void
    {
        if ($transaction->auditUser === null) {
            return;
        }

        $transaction->auditOldValues = $transaction->originalAuditSnapshot();
    }

    public function updated(Transaction $transaction): void
    {
        if ($transaction->auditUser === null) {
            return;
        }

        $action = $this->resolveAction($transaction);

        if ($action === null) {
            return;
        }

        $this->write($transaction, $action, $transaction->auditOldValues ?? $transaction->auditSnapshot());
    }

    /**
     * Soft delete transaksi terverifikasi wajib punya jejak (BR-11).
     */
    public function deleted(Transaction $transaction): void
    {
        if ($transaction->auditUser === null || $transaction->status !== Transaction::STATUS_TERVERIFIKASI) {
            return;
        }

        $this->write($transaction, TransactionAuditLog::ACTION_DELETED, $transaction->auditSnapshot());
    }

    /**
     * Tentukan jenis aksi dari transisi status yang terjadi.
     */
    private function resolveAction(Transaction $transaction): ?string
    {
        $oldStatus = $transaction->auditOldValues['status'] ?? $transaction->getOriginal('status');
        $newStatus = $transaction->status;

        if ($oldStatus === $newStatus) {
            return $transaction->wasChanged(['category_id', 'type', 'amount', 'transaction_date', 'description'])
                ? TransactionAuditLog::ACTION_UPDATED
                : null;
        }

        return match (true) {
            $newStatus === Transaction::STATUS_TERVERIFIKASI => TransactionAuditLog::ACTION_VERIFIED,
            $newStatus === Transaction::STATUS_DITOLAK => TransactionAuditLog::ACTION_REJECTED,
            $newStatus === Transaction::STATUS_MENUNGGU_VERIFIKASI && $oldStatus === Transaction::STATUS_TERVERIFIKASI => TransactionAuditLog::ACTION_UPDATED,
            $newStatus === Transaction::STATUS_MENUNGGU_VERIFIKASI => TransactionAuditLog::ACTION_SUBMITTED,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $oldValues
     */
    private function write(Transaction $transaction, string $action, array $oldValues): void
    {
        $transaction->auditLogs()->create([
            'user_id' => $transaction->auditUser->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $transaction->auditSnapshot(),
            'reason' => $transaction->auditReason,
        ]);

        // Hindari log ganda bila model yang sama disimpan lagi pada request ini.
        $transaction->auditUser = null;
        $transaction->auditReason = null;
        $transaction->auditOldValues = null;
    }
}
