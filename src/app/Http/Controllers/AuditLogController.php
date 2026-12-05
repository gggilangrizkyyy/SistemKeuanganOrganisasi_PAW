<?php

namespace App\Http\Controllers;

use App\Models\TransactionAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Jejak audit seluruh transaksi dengan filter (FR-11, PG-10).
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', TransactionAuditLog::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', Rule::in(array_keys(TransactionAuditLog::actionLabels()))],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'transaction_id' => ['nullable', 'integer', 'exists:transactions,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ], [
            'date_from.date' => 'Format tanggal awal tidak valid.',
            'date_to.date' => 'Format tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'action.in' => 'Aksi yang dipilih tidak valid.',
            'user_id.exists' => 'Pengguna yang dipilih tidak ditemukan.',
            'transaction_id.exists' => 'Transaksi yang dipilih tidak ditemukan.',
        ]);

        $search = trim((string) ($filters['q'] ?? ''));

        $logs = TransactionAuditLog::query()
            ->with([
                'user:id,name',
                'transaction' => fn ($query) => $query->withTrashed(),
            ])
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'transaction',
                fn (Builder $transaction) => $transaction
                    ->withTrashed()
                    ->where('description', 'like', '%'.$search.'%'),
            ))
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['user_id'] ?? null, fn (Builder $query, $userId) => $query->where('user_id', $userId))
            ->when($filters['transaction_id'] ?? null, fn (Builder $query, $transactionId) => $query->where('transaction_id', $transactionId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'hasFilters' => collect($filters)->contains(fn ($value) => $value !== null && $value !== ''),
            'actionOptions' => TransactionAuditLog::actionLabels(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
