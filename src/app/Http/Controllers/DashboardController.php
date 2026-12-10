<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BalanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly BalanceService $balances) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isKetua = $user->isKetuaPengawas();

        return view('dashboard', [
            'balance' => $this->balances->balance(),
            'incomeThisMonth' => $this->balances->incomeThisMonth(),
            'expenseThisMonth' => $this->balances->expenseThisMonth(),
            'queueCount' => $isKetua
                ? $this->balances->pendingCount()
                : $this->balances->needsActionCount(),
            'isKetua' => $isKetua,
            'recentTransactions' => Transaction::query()
                ->with('category')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
