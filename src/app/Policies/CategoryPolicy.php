<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    /**
     * Kedua role boleh melihat daftar kategori (matriks 5.3).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Category $category): bool
    {
        return true;
    }

    /**
     * Hanya Bendahara yang boleh menambah kategori.
     */
    public function create(User $user): bool
    {
        return $user->isBendahara();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isBendahara();
    }

    /**
     * Hanya Bendahara. Pengecekan "sudah dipakai transaksi" dilakukan di
     * service/controller karena butuh query lintas tabel (BR-06).
     */
    public function delete(User $user, Category $category): bool
    {
        return $user->isBendahara();
    }

    public function toggle(User $user, Category $category): bool
    {
        return $user->isBendahara();
    }
}
