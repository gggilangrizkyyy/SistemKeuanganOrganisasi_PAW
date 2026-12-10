<?php

namespace App\Policies;

use App\Models\User;

class TransactionAuditLogPolicy
{
    /**
     * Jejak audit hanya untuk Ketua/Pengawas (matriks 5.3, AC-11.3).
     */
    public function viewAny(User $user): bool
    {
        return $user->isKetuaPengawas();
    }
}
