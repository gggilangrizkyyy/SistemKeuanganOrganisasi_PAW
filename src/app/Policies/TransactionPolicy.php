<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /**
     * Kedua role boleh melihat daftar dan detail transaksi (A-02).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return true;
    }

    /**
     * Hanya Bendahara yang mencatat transaksi.
     */
    public function create(User $user): bool
    {
        return $user->isBendahara();
    }

    /**
     * Draft/ditolak bebas diubah; terverifikasi boleh dengan alasan (BR-05);
     * menunggu verifikasi terkunci (BR-12).
     */
    public function update(User $user, Transaction $transaction): bool
    {
        return $user->isBendahara()
            && $transaction->status !== Transaction::STATUS_MENUNGGU_VERIFIKASI;
    }

    /**
     * Hapus memakai soft delete; menunggu verifikasi terkunci (BR-12).
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->isBendahara()
            && $transaction->status !== Transaction::STATUS_MENUNGGU_VERIFIKASI;
    }

    /**
     * Ajukan verifikasi hanya dari draft/ditolak. Syarat minimal satu bukti
     * (BR-09) divalidasi di TransactionService agar pesannya jelas (NFR-04).
     */
    public function submit(User $user, Transaction $transaction): bool
    {
        return $user->isBendahara()
            && in_array($transaction->status, [Transaction::STATUS_DRAFT, Transaction::STATUS_DITOLAK], true);
    }

    /**
     * Halaman antrean verifikasi hanya untuk Ketua/Pengawas.
     */
    public function verifyAny(User $user): bool
    {
        return $user->isKetuaPengawas();
    }

    /**
     * Verifikasi/tolak hanya Ketua dan hanya saat menunggu verifikasi (BR-03).
     */
    public function verify(User $user, Transaction $transaction): bool
    {
        return $user->isKetuaPengawas()
            && $transaction->status === Transaction::STATUS_MENUNGGU_VERIFIKASI;
    }

    public function reject(User $user, Transaction $transaction): bool
    {
        return $this->verify($user, $transaction);
    }

    /**
     * Unggah/ganti/hapus bukti hanya Bendahara pada draft/ditolak.
     */
    public function upload(User $user, Transaction $transaction): bool
    {
        return $user->isBendahara()
            && in_array($transaction->status, [Transaction::STATUS_DRAFT, Transaction::STATUS_DITOLAK], true);
    }

    /**
     * Kedua role boleh melihat/mengunduh bukti lewat route berotorisasi.
     */
    public function viewAttachment(User $user, Transaction $transaction): bool
    {
        return true;
    }

    /**
     * Jejak audit hanya untuk Ketua/Pengawas (matriks 5.3).
     */
    public function viewAudit(User $user, Transaction $transaction): bool
    {
        return $user->isKetuaPengawas();
    }
}
