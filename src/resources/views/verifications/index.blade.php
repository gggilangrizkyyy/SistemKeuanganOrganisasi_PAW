<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div>
                <h1 class="page-title">Verifikasi Transaksi</h1>
                <p class="page-subtitle mb-0">Periksa data dan bukti sebelum menyetujui atau menolak.</p>
            </div>

            <span class="badge rounded-pill badge-queue tabular-nums fs-6" aria-live="polite">
                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                {{ $transactions->total() }} menunggu
            </span>
        </div>
    </x-slot>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 fw-semibold mb-0">Antrean Menunggu Verifikasi</h2>
            <span class="small text-body-secondary">
                @if ($transactions->total() > 0)
                    Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari {{ $transactions->total() }} transaksi
                @else
                    0 transaksi
                @endif
            </span>
        </div>

        @if ($transactions->isEmpty())
            <x-empty-state
                icon="bi-inbox"
                title="Antrean verifikasi kosong"
                message="Tidak ada transaksi yang menunggu keputusan saat ini. Antrean akan terisi otomatis ketika Bendahara mengajukan transaksi."
            />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="text-end">Nominal</th>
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
                                    @else
                                        · <span class="text-danger">belum ada bukti</span>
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
                            <td class="text-end">
                                <a href="{{ route('transactions.show', $transaction) }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-search me-1" aria-hidden="true"></i> Periksa
                                </a>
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
