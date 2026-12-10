<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteTransactionRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(Transaction::types())],
            'status' => ['nullable', Rule::in(Transaction::statuses())],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ], [
            'date_from.date' => 'Format tanggal awal tidak valid.',
            'date_to.date' => 'Format tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'type.in' => 'Jenis transaksi yang dipilih tidak valid.',
            'status.in' => 'Status transaksi yang dipilih tidak valid.',
            'category_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
        ]);

        $search = trim((string) ($filters['q'] ?? ''));

        $transactions = Transaction::query()
            ->with(['category', 'creator', 'verifier'])
            ->withCount('attachments')
            ->when($search !== '', fn (Builder $query) => $query->where('description', 'like', '%'.$search.'%'))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['category_id'] ?? null, fn (Builder $query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '<=', $date))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'type']),
            'filters' => $filters,
            'hasFilters' => collect($filters)->contains(fn ($value) => $value !== null && $value !== ''),
            'typeOptions' => Transaction::typeLabels(),
            'statusOptions' => Transaction::statusLabels(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Transaction::class);

        $type = (string) $request->query('type', Transaction::TYPE_PEMASUKAN);

        if (! in_array($type, Transaction::types(), true)) {
            $type = Transaction::TYPE_PEMASUKAN;
        }

        return view('transactions.create', [
            'type' => $type,
            'typeLabel' => Transaction::typeLabels()[$type],
            'categoryOptions' => $this->categoryOptions($type),
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $transaction = $this->transactions->create($request->user(), $request->validated());

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', 'Transaksi berhasil disimpan sebagai draft.');
    }

    public function show(Request $request, Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        $transaction->load([
            'category',
            'creator',
            'verifier',
            'attachments.uploader',
        ]);

        $canViewAudit = $request->user()->can('viewAudit', $transaction);

        if ($canViewAudit) {
            $transaction->load(['auditLogs' => fn ($query) => $query->with('user')->latest('id')]);
        }

        return view('transactions.show', [
            'transaction' => $transaction,
            'canViewAudit' => $canViewAudit,
        ]);
    }

    public function edit(Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        return view('transactions.edit', [
            'transaction' => $transaction,
            'type' => $transaction->type,
            'typeLabel' => Transaction::typeLabels()[$transaction->type],
            'categoryOptions' => $this->categoryOptions($transaction->type, $transaction),
            'today' => now()->toDateString(),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $wasVerified = $transaction->status === Transaction::STATUS_TERVERIFIKASI;

        $this->transactions->update(
            $transaction,
            $request->user(),
            $request->validated(),
            $request->input('reason'),
        );

        return redirect()
            ->route('transactions.show', $transaction)
            ->with(
                'status',
                $wasVerified
                    ? 'Perubahan disimpan dan transaksi diajukan ulang untuk verifikasi.'
                    : 'Transaksi berhasil diperbarui.',
            );
    }

    public function destroy(DeleteTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->transactions->delete($transaction, $request->user(), $request->input('reason'));

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transaksi berhasil dihapus.');
    }

    public function submit(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('submit', $transaction);

        $this->transactions->submit($transaction, $request->user());

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', 'Transaksi diajukan untuk verifikasi.');
    }

    /**
     * Hanya kategori aktif berjenis sama; kategori lama yang nonaktif tetap
     * ditampilkan saat mengubah data lama.
     *
     * @return array<int, string>
     */
    private function categoryOptions(string $type, ?Transaction $transaction = null): array
    {
        return Category::query()
            ->where('type', $type)
            ->where(function (Builder $query) use ($transaction) {
                $query->where('is_active', true);

                if ($transaction) {
                    $query->orWhere('id', $transaction->category_id);
                }
            })
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
