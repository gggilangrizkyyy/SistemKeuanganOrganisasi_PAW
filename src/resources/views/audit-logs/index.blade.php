<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div>
                <h1 class="page-title">Jejak Audit</h1>
                <p class="page-subtitle mb-0">Riwayat perubahan transaksi yang tercatat otomatis oleh sistem.</p>
            </div>

            <span class="badge text-bg-info">
                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Hanya baca
            </span>
        </div>
    </x-slot>

    <x-filter-bar id="auditFilter" action="{{ route('audit-logs.index') }}">
        <div class="col-12 col-lg-4">
            <label for="auditSearch" class="form-label">Cari keterangan transaksi</label>
            <input
                type="search"
                id="auditSearch"
                name="q"
                value="{{ $filters['q'] ?? '' }}"
                class="form-control"
                placeholder="Kata kunci keterangan"
            >
        </div>

        <div class="col-6 col-lg-2">
            <label for="auditAction" class="form-label">Aksi</label>
            <select id="auditAction" name="action" class="form-select">
                <option value="">Semua aksi</option>
                @foreach ($actionOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['action'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-lg-3">
            <label for="auditUser" class="form-label">Pelaku</label>
            <select id="auditUser" name="user_id" class="form-select">
                <option value="">Semua pengguna</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-lg-3">
            <label for="auditTransaction" class="form-label">ID Transaksi</label>
            <input
                type="number"
                min="1"
                id="auditTransaction"
                name="transaction_id"
                value="{{ $filters['transaction_id'] ?? '' }}"
                class="form-control tabular-nums"
                placeholder="mis. 12"
            >
        </div>

        <div class="col-6 col-lg-3">
            <label for="auditDateFrom" class="form-label">Dari tanggal</label>
            <input
                type="date"
                id="auditDateFrom"
                name="date_from"
                value="{{ $filters['date_from'] ?? '' }}"
                class="form-control"
            >
        </div>

        <div class="col-6 col-lg-3">
            <label for="auditDateTo" class="form-label">Sampai tanggal</label>
            <input
                type="date"
                id="auditDateTo"
                name="date_to"
                value="{{ $filters['date_to'] ?? '' }}"
                class="form-control @error('date_to') is-invalid @enderror"
            >
            @error('date_to')
                <div class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 col-lg-6 d-flex flex-wrap justify-content-lg-end align-items-end gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1 flex-lg-grow-0">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i> Terapkan
            </button>
            <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary flex-grow-1 flex-lg-grow-0">Reset</a>
        </div>
    </x-filter-bar>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 fw-semibold mb-0">Log Perubahan</h2>
            <span class="small text-body-secondary">
                @if ($logs->total() > 0)
                    Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} log
                @else
                    0 log
                @endif
            </span>
        </div>

        @if ($logs->isEmpty())
            <x-empty-state
                icon="bi-shield-slash"
                title="{{ $hasFilters ? 'Tidak ada log yang cocok' : 'Belum ada jejak audit' }}"
                message="{{ $hasFilters
                    ? 'Coba longgarkan filter atau reset untuk melihat seluruh jejak audit.'
                    : 'Jejak audit akan tercatat otomatis saat transaksi diajukan, diverifikasi, ditolak, diubah, atau dihapus.' }}"
            />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Transaksi</th>
                        <th scope="col">Pelaku</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Perubahan</th>
                        <th scope="col">Alasan</th>
                        <th scope="col" class="text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $actionClasses = [
                            \App\Models\TransactionAuditLog::ACTION_UPDATED => 'text-bg-warning',
                            \App\Models\TransactionAuditLog::ACTION_DELETED => 'text-bg-danger',
                            \App\Models\TransactionAuditLog::ACTION_SUBMITTED => 'text-bg-info',
                            \App\Models\TransactionAuditLog::ACTION_VERIFIED => 'text-bg-success',
                            \App\Models\TransactionAuditLog::ACTION_REJECTED => 'text-bg-danger',
                        ];
                        $actionIcons = [
                            \App\Models\TransactionAuditLog::ACTION_UPDATED => 'bi-pencil-square',
                            \App\Models\TransactionAuditLog::ACTION_DELETED => 'bi-trash',
                            \App\Models\TransactionAuditLog::ACTION_SUBMITTED => 'bi-send',
                            \App\Models\TransactionAuditLog::ACTION_VERIFIED => 'bi-check2-circle',
                            \App\Models\TransactionAuditLog::ACTION_REJECTED => 'bi-x-octagon',
                        ];
                    @endphp

                    @foreach ($logs as $log)
                        @php
                            $transaction = $log->transaction;
                            $transactionDeleted = $transaction?->trashed() ?? false;
                            $changes = $log->changes();
                        @endphp

                        <tr>
                            <td class="text-nowrap tabular-nums small">
                                {{ \App\Support\Formatters::dateTime($log->created_at) }}
                            </td>
                            <td>
                                @if ($transaction)
                                    @if ($transactionDeleted)
                                        <span class="fw-semibold">{{ $transaction->description }}</span>
                                        <div class="small text-body-secondary">
                                            <span class="badge text-bg-secondary">Dihapus</span>
                                            #{{ $transaction->id }}
                                        </div>
                                    @else
                                        <a
                                            href="{{ route('transactions.show', $transaction) }}"
                                            class="fw-semibold link-body-emphasis text-decoration-none"
                                        >
                                            {{ $transaction->description }}
                                        </a>
                                        <div class="small text-body-secondary tabular-nums">#{{ $transaction->id }}</div>
                                    @endif
                                @else
                                    <span class="text-body-secondary">Transaksi #{{ $log->transaction_id }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $log->user?->name ?? '—' }}</div>
                                <div class="small text-body-secondary">
                                    {{ $log->user?->isKetuaPengawas() ? 'Ketua/Pengawas' : 'Bendahara' }}
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <span class="badge {{ $actionClasses[$log->action] ?? 'text-bg-secondary' }}">
                                    <i class="bi {{ $actionIcons[$log->action] ?? 'bi-question-circle' }} me-1" aria-hidden="true"></i>
                                    {{ $log->action_label }}
                                </span>
                            </td>
                            <td>
                                @if ($log->action === \App\Models\TransactionAuditLog::ACTION_DELETED)
                                    <span class="small text-body-secondary">Soft delete — data fisik tetap tersimpan.</span>
                                @elseif ($changes === [])
                                    <span class="small text-body-secondary">Tidak ada perubahan bidang.</span>
                                @else
                                    <ul class="list-unstyled small mb-0">
                                        @foreach (array_slice($changes, 0, 2) as $change)
                                            <li>
                                                <span class="text-body-secondary">{{ $change['label'] }}:</span>
                                                <span class="tabular-nums">{{ $change['old'] }}</span>
                                                <i class="bi bi-arrow-right mx-1" aria-hidden="true"></i>
                                                <span class="fw-semibold tabular-nums">{{ $change['new'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="small">
                                @if ($log->reason)
                                    <span title="{{ $log->reason }}">{{ \Illuminate\Support\Str::limit($log->reason, 60) }}</span>
                                @else
                                    <span class="text-body-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#auditDetail{{ $log->id }}"
                                    aria-expanded="false"
                                    aria-controls="auditDetail{{ $log->id }}"
                                >
                                    <i class="bi bi-code-slash me-1" aria-hidden="true"></i> JSON
                                </button>
                            </td>
                        </tr>

                        <tr class="collapse" id="auditDetail{{ $log->id }}">
                            <td colspan="7" class="bg-body-tertiary">
                                <div class="row g-3">
                                    <div class="col-12 col-lg-6">
                                        <p class="small fw-semibold mb-1">Nilai lama</p>
                                        <pre class="audit-json font-monospace small mb-0">{{ json_encode($log->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <p class="small fw-semibold mb-1">Nilai baru</p>
                                        <pre class="audit-json font-monospace small mb-0">{{ json_encode($log->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                    <div class="col-12">
                                        <dl class="row small mb-0">
                                            <dt class="col-sm-3">Log ID</dt>
                                            <dd class="col-sm-9 font-monospace">#{{ $log->id }}</dd>
                                            <dt class="col-sm-3">Transaksi ID</dt>
                                            <dd class="col-sm-9 font-monospace">#{{ $log->transaction_id }}</dd>
                                            <dt class="col-sm-3">Waktu</dt>
                                            <dd class="col-sm-9 tabular-nums">{{ \App\Support\Formatters::dateTime($log->created_at) }}</dd>
                                            <dt class="col-sm-3">Alasan</dt>
                                            <dd class="col-sm-9">{{ $log->reason ?? '—' }}</dd>
                                        </dl>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            @if ($logs->hasPages())
                <div class="card-body border-top">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
