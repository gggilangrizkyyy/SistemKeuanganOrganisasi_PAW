<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h1 class="page-title mb-0">{{ $transaction->description }}</h1>
                    <x-status-badge :status="$transaction->status" />
                </div>
                <p class="page-subtitle mb-0">
                    {{ \App\Support\Formatters::date($transaction->transaction_date) }}
                    · {{ $transaction->category?->name ?? 'Tanpa kategori' }}
                </p>
            </div>

            <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
            </a>
        </div>
    </x-slot>

    @if ($transaction->status === \App\Models\Transaction::STATUS_DITOLAK && $transaction->rejection_reason)
        <div class="alert alert-danger" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-x-octagon-fill mt-1" aria-hidden="true"></i>
                <div>
                    <strong>Transaksi ditolak.</strong>
                    {{ $transaction->rejection_reason }}
                </div>
            </div>
        </div>
    @endif

    @if ($transaction->status === \App\Models\Transaction::STATUS_MENUNGGU_VERIFIKASI)
        <div class="alert alert-warning" role="status">
            <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
            Transaksi sedang menunggu verifikasi dan terkunci sampai diputuskan Ketua/Pengawas.
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h2 class="h6 fw-semibold mb-0">Detail Transaksi</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Tanggal</dt>
                        <dd class="col-sm-8 tabular-nums">{{ \App\Support\Formatters::date($transaction->transaction_date) }}</dd>

                        <dt class="col-sm-4">Jenis</dt>
                        <dd class="col-sm-8"><x-category-type-badge :type="$transaction->type" /></dd>

                        <dt class="col-sm-4">Kategori</dt>
                        <dd class="col-sm-8">{{ $transaction->category?->name ?? '—' }}</dd>

                        <dt class="col-sm-4">Nominal</dt>
                        <dd class="col-sm-8 tabular-nums fw-semibold {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? 'text-success' : 'text-danger' }}">
                            {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? '+' : '−' }}
                            {{ \App\Support\Formatters::rupiah($transaction->amount) }}
                        </dd>

                        <dt class="col-sm-4">Keterangan</dt>
                        <dd class="col-sm-8">{{ $transaction->description }}</dd>

                        <dt class="col-sm-4">Dicatat oleh</dt>
                        <dd class="col-sm-8">
                            {{ $transaction->creator?->name ?? '—' }}
                            <span class="text-body-secondary small">
                                · {{ \App\Support\Formatters::dateTime($transaction->created_at) }}
                            </span>
                        </dd>

                        @if ($transaction->verified_at)
                            <dt class="col-sm-4">Diverifikasi oleh</dt>
                            <dd class="col-sm-8">
                                {{ $transaction->verifier?->name ?? '—' }}
                                <span class="text-body-secondary small">
                                    · {{ \App\Support\Formatters::dateTime($transaction->verified_at) }}
                                </span>
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 class="h6 fw-semibold mb-0">Bukti Transaksi</h2>
                    <span class="small text-body-secondary">{{ $transaction->attachments->count() }} berkas</span>
                </div>

                @if ($transaction->attachments->isEmpty())
                    <x-empty-state
                        icon="bi-paperclip"
                        title="Belum ada bukti"
                        message="Transaksi memerlukan minimal satu bukti sebelum dapat diajukan untuk verifikasi."
                        class="py-4"
                    />
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($transaction->attachments as $attachment)
                            <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi {{ str_starts_with((string) $attachment->mime_type, 'image/') ? 'bi-file-earmark-image' : 'bi-file-earmark-pdf' }} fs-5" aria-hidden="true"></i>
                                    <div>
                                        <div class="fw-semibold">{{ $attachment->original_name }}</div>
                                        <div class="small text-body-secondary">
                                            {{ $attachment->human_size }}
                                            · diunggah {{ $attachment->uploader?->name ?? '—' }}
                                            · {{ \App\Support\Formatters::dateTime($attachment->created_at) }}
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($canViewAudit)
                <div class="card mt-3">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 class="h6 fw-semibold mb-0">Riwayat Perubahan</h2>
                        <span class="small text-body-secondary">Hanya terlihat oleh Ketua/Pengawas</span>
                    </div>

                    @if ($transaction->auditLogs->isEmpty())
                        <x-empty-state
                            icon="bi-clock-history"
                            title="Belum ada riwayat"
                            message="Perubahan pada transaksi terverifikasi akan tercatat di sini."
                            class="py-4"
                        />
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($transaction->auditLogs as $log)
                                <li class="list-group-item">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge text-bg-secondary">{{ $log->action_label }}</span>
                                            <span class="small text-body-secondary">
                                                {{ $log->user?->name ?? '—' }}
                                                · {{ \App\Support\Formatters::dateTime($log->created_at) }}
                                            </span>
                                        </div>
                                    </div>

                                    @if ($log->reason)
                                        <p class="small mb-1 mt-2"><strong>Alasan:</strong> {{ $log->reason }}</p>
                                    @endif

                                    @if ($changes = $log->changes())
                                        <ul class="small text-body-secondary mb-0 mt-1">
                                            @foreach ($changes as $change)
                                                <li>{{ $change['label'] }}: {{ $change['old'] }} → {{ $change['new'] }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>

        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h2 class="h6 fw-semibold mb-0">Aksi</h2>
                </div>
                <div class="card-body d-grid gap-2">
                    @can('update', $transaction)
                        <a href="{{ route('transactions.edit', $transaction) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Ubah Transaksi
                        </a>
                    @endcan

                    @if (in_array($transaction->status, [\App\Models\Transaction::STATUS_DRAFT, \App\Models\Transaction::STATUS_DITOLAK], true))
                        @if ($transaction->attachments->isNotEmpty())
                            <form method="POST" action="{{ route('transactions.submit', $transaction) }}" data-confirm="Ajukan transaksi ini untuk verifikasi?">
                                @csrf
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-send-check me-1" aria-hidden="true"></i> Ajukan Verifikasi
                                </button>
                            </form>
                        @else
                            <button type="button" class="btn btn-success" disabled>
                                <i class="bi bi-send-check me-1" aria-hidden="true"></i> Ajukan Verifikasi
                            </button>
                            <p class="small text-body-secondary mb-0">
                                Tambahkan minimal satu bukti transaksi sebelum mengajukan verifikasi.
                            </p>
                        @endif
                    @endif

                    @can('delete', $transaction)
                        @if ($transaction->status === \App\Models\Transaction::STATUS_TERVERIFIKASI)
                            <button
                                type="button"
                                class="btn btn-outline-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteTransactionModal"
                            >
                                <i class="bi bi-trash me-1" aria-hidden="true"></i> Hapus Transaksi
                            </button>
                        @else
                            <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" data-confirm="Hapus transaksi ini? Data akan dihapus dari daftar dan saldo.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-trash me-1" aria-hidden="true"></i> Hapus Transaksi
                                </button>
                            </form>
                        @endif
                    @endcan

                    @cannot('update', $transaction)
                        @if ($transaction->status === \App\Models\Transaction::STATUS_MENUNGGU_VERIFIKASI)
                            <p class="small text-body-secondary mb-0">
                                Menunggu keputusan Ketua/Pengawas sebelum dapat diubah atau dihapus.
                            </p>
                        @endif
                    @endcannot
                </div>
            </div>
        </div>
    </div>

    @if ($transaction->status === \App\Models\Transaction::STATUS_TERVERIFIKASI)
        <x-confirm-reason-modal
            id="deleteTransactionModal"
            title="Hapus Transaksi Terverifikasi"
            description="Transaksi terverifikasi akan dikeluarkan dari saldo. Tindakan ini tercatat pada jejak audit."
            :action="route('transactions.destroy', $transaction)"
            method="DELETE"
            field-label="Alasan Penghapusan"
            confirm-label="Hapus Transaksi"
        />
    @endif
</x-app-layout>
