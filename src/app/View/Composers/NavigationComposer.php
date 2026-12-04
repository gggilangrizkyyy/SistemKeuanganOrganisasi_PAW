<?php

namespace App\View\Composers;

use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NavigationComposer
{
    /**
     * Hitung antrean verifikasi sekali per request untuk pill badge navbar.
     */
    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with(
            'pendingVerificationCount',
            $user?->isKetuaPengawas()
                ? Transaction::query()->pending()->count()
                : 0,
        );
    }
}
