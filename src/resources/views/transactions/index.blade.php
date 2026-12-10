<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div>
                <h1 class="page-title">Transaksi</h1>
                <p class="page-subtitle">Catatan pemasukan dan pengeluaran organisasi</p>
            </div>

            @can('create', \App\Models\Transaction::class)
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('transactions.create', ['type' => 'pemasukan']) }}" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Pemasukan
                    </a>
                    <a href="{{ route('transactions.create', ['type' => 'pengeluaran']) }}" class="btn btn-outline-danger">
                        <i class="bi bi-dash-lg me-1" aria-hidden="true"></i> Tambah Pengeluaran
                    </a>
                </div>
            @endcan
        </div>
    </x-slot>

    <x-filter-bar id="transactionFilter" action="{{ route('transactions.index') }}">
        <div class="col-12 col-lg-4">
            <label for="q" class="form-label">Cari keterangan</label>
            <input
                type="search"
                id="q"
                name="q"
                value="{{ $filters['q'] ?? '' }}"
                class="form-control"
                placeholder="Kata kunci keterangan"
            >
        </div>

        <div class="col-6 col-lg-2">
            <label for="filterType" class="form-label">Jenis</label>
            <select id="filterType" name="type" class="form-select">
                <option value="">Semua jenis</option>
                @foreach ($typeOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-lg-2">
            <label for="filterStatus" class="form-label">Status</label>
            <select id="filterStatus" name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-lg-4">
            <label for="filterCategory" class="form-label">Kategori</label>
            <select id="filterCategory" name="category_id" class="form-select">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                        {{ $category->name }} ({{ $typeOptions[$category->type] ?? $category->type }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-lg-3">
            <label for="dateFrom" class="form-label">Dari tanggal</label>
            <input type="date" id="dateFrom" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control @error('date_from') is-invalid @enderror">
        </div>

        <div class="col-6 col-lg-3">
            <label for="dateTo" class="form-label">Sampai tanggal</label>
            <input type="date" id="dateTo" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control @error('date_to') is-invalid @enderror">
        </div>

        <div class="col-12 col-lg-6 d-flex flex-wrap justify-content-lg-end gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1 flex-lg-grow-0">
                <i class="bi bi-search me-1" aria-hidden="true"></i> Terapkan
            </button>
            <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary flex-grow-1 flex-lg-grow-0">Reset</a>
        </div>
    </x-filter-bar>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 fw-semibold mb-0">Daftar Transaksi</h2>
            <span class="small text-body-secondary">
                @if ($transactions->total() > 0)
                    Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari {{ $transactions->total() }} transaksi
                @else
                    0 transaksi
                @endif
            </span>
        </div>

        @if ($transactions->isEmpty())
            @if ($hasFilters)
                <x-empty-state
                    icon="bi-search"
                    title="Data tidak ditemukan"
                    message="Tidak ada transaksi yang cocok dengan filter. Ubah kata kunci atau rentang tanggal, lalu terapkan kembali."
                />
            @else
                <x-empty-state
                    icon="bi-inbox"
                    title="Belum ada transaksi pada periode ini"
                    message="Mulai catat pemasukan atau pengeluaran agar saldo organisasi terdokumentasi."
                />
            @endif
        @else
            <x-table>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="text-end">Nominal</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td class="text-nowrap tabular-nums">
                                {{ \App\Support\Formatters::date($transaction->transaction_date) }}
                            </td>
                            <td>
                                <a
                                    href="{{ route('transactions.show', $transaction) }}"
                                    class="fw-semibold link-body-emphasis text-decoration-none"
                                >
                                    {{ $transaction->description }}
                                </a>
                                <div class="small text-body-secondary">
                                    {{ $transaction->creator?->name ?? '—' }}
                                    @if ($transaction->attachments_count > 0)
                                        · <i class="bi bi-paperclip" aria-hidden="true"></i> {{ $transaction->attachments_count }} bukti
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>{{ $transaction->category?->name ?? '—' }}</div>
                                <x-category-type-badge :type="$transaction->type" class="mt-1" />
                            </td>
                            <td class="text-end tabular-nums fw-semibold {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? 'text-success' : 'text-danger' }}">
                                {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? '+' : '−' }}
                                {{ \App\Support\Formatters::rupiah($transaction->amount) }}
                            </td>
                            <td>
                                <x-status-badge :status="$transaction->status" />
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <a href="{{ route('transactions.show', $transaction) }}" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i> Detail
                                    </a>
                                    @can('update', $transaction)
                                        <a href="{{ route('transactions.edit', $transaction) }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Ubah
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            @if ($transactions->hasPages())
                <div class="card-body border-top">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
