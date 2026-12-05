<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectTransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    /**
     * Antrean transaksi menunggu verifikasi (PG-08, khusus Ketua/Pengawas).
     */
    public function index(Request $request): View
    {
        $this->authorize('verifyAny', Transaction::class);

        $transactions = Transaction::query()
            ->pending()
            ->with(['category', 'creator'])
            ->withCount('attachments')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('verifications.index', [
            'transactions' => $transactions,
        ]);
    }

    /**
     * Setujui transaksi: status terverifikasi + verified_by/verified_at (AC-05.1).
     */
    public function approve(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('verify', $transaction);

        $this->transactions->verify($transaction, $request->user());

        return redirect()
            ->route('verifications.index')
            ->with('status', 'Transaksi berhasil diverifikasi.');
    }

    /**
     * Tolak transaksi dengan alasan minimal 10 karakter (AC-05.2, BR-08).
     */
    public function reject(RejectTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->transactions->reject(
            $transaction,
            $request->user(),
            $request->validated('reason'),
        );

        return redirect()
            ->route('verifications.index')
            ->with('status', 'Transaksi ditolak. Bendahara dapat memperbaiki dan mengajukan ulang.');
    }
}
