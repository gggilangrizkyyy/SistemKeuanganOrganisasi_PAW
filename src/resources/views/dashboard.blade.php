<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Ringkasan kondisi kas organisasi</p>
        </div>
    </x-slot>

    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Saldo Kas Terverifikasi"
                :value="\App\Support\Formatters::rupiah($balance)"
                hint="Hanya transaksi terverifikasi yang dihitung"
                variant="primary"
                icon="bi-wallet2"
                :negative="$balance < 0"
            />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Pemasukan Bulan Ini"
                :value="'+ '.\App\Support\Formatters::rupiah($incomeThisMonth)"
                hint="Transaksi terverifikasi bulan berjalan"
                variant="success"
                icon="bi-arrow-down-left-circle"
            />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Pengeluaran Bulan Ini"
                :value="'− '.\App\Support\Formatters::rupiah($expenseThisMonth)"
                hint="Transaksi terverifikasi bulan berjalan"
                variant="danger"
                icon="bi-arrow-up-right-circle"
            />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Status Antrean"
                :value="$queueCount.' transaksi'"
                :hint="$isKetua ? 'Menunggu verifikasi' : 'Draft & ditolak perlu ditindaklanjuti'"
                variant="warning"
                icon="bi-hourglass-split"
            >
                @if ($isKetua)
                    <a href="{{ route('verifications.index') }}" class="btn btn-warning btn-sm mt-3">
                        <i class="bi bi-search me-1" aria-hidden="true"></i> Periksa Sekarang
                    </a>
                @else
                    <a href="{{ route('transactions.index') }}" class="btn btn-outline-warning btn-sm mt-3">
                        <i class="bi bi-list-check me-1" aria-hidden="true"></i> Tindak Lanjuti
                    </a>
                @endif
            </x-kpi-card>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 fw-semibold mb-0">Transaksi Terbaru</h2>
            <a href="{{ route('transactions.index') }}" class="small link-body-emphasis">
                Lihat semua
            </a>
        </div>

        @if ($recentTransactions->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                title="Belum ada transaksi"
                message="Transaksi terbaru akan tampil di sini setelah Bendahara mencatat pemasukan atau pengeluaran."
            />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="text-end">Nominal</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentTransactions as $transaction)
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
                            </td>
                            <td>{{ $transaction->category?->name ?? '—' }}</td>
                            <td class="text-end tabular-nums fw-semibold {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? 'text-success' : 'text-danger' }}">
                                {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? '+' : '−' }}
                                {{ \App\Support\Formatters::rupiah($transaction->amount) }}
                            </td>
                            <td>
                                <x-status-badge :status="$transaction->status" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </div>
</x-app-layout>
