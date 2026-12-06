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
        {{-- Kolom kiri: Detail & Aksi (col-lg-5) --}}
        <div class="col-12 col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h2 class="h6 fw-semibold mb-0">Detail Transaksi</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-3">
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

            @can('verify', $transaction)
                <div class="card mt-3 border-warning">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 class="h6 fw-semibold mb-0">Keputusan Verifikasi</h2>
                        <span class="badge text-bg-warning">Menunggu</span>
                    </div>
                    <div class="card-body">
                        <p class="small text-body-secondary">
                            Periksa rincian transaksi dan seluruh bukti di panel kanan sebelum memberi keputusan.
                        </p>

                        <div class="d-grid gap-2">
                            <form
                                method="POST"
                                action="{{ route('verifications.approve', $transaction) }}"
                                data-confirm="Setujui transaksi ini? Transaksi akan masuk perhitungan saldo."
                            >
                                @csrf
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Setujui Transaksi
                                </button>
                            </form>

                            <button
                                type="button"
                                class="btn btn-outline-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#rejectTransactionModal"
                            >
                                <i class="bi bi-x-octagon me-1" aria-hidden="true"></i> Tolak Transaksi
                            </button>
                        </div>
                    </div>
                </div>
            @endcan

            @if (auth()->user()?->isBendahara())
                <div class="card mt-3">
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
            @endif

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

        {{-- Kolom kanan: Pratinjau Bukti + Dropzone (col-lg-7) --}}
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 class="h6 fw-semibold mb-0">Pratinjau Bukti</h2>
                    <span class="small text-body-secondary">
                        {{ $transaction->attachments->count() }} berkas
                        <span class="text-body-secondary">· maks. 3</span>
                    </span>
                </div>

                <div class="card-body d-flex flex-column">
                    {{-- Nav tab untuk multi-lampiran --}}
                    @if ($transaction->attachments->count() > 1)
                        <ul class="nav nav-tabs mb-3" role="tablist" id="attachmentTabs">
                            @foreach ($transaction->attachments as $index => $attachment)
                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link {{ $index === 0 ? 'active' : '' }}"
                                        data-bs-toggle="tab"
                                        data-bs-target="#attachment-{{ $attachment->id }}"
                                        type="button"
                                        role="tab"
                                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                                    >
                                        <i class="bi {{ str_starts_with((string) $attachment->mime_type, 'image/') ? 'bi-file-earmark-image' : 'bi-file-earmark-pdf' }} me-1" aria-hidden="true"></i>
                                        {{ Str::limit($attachment->original_name, 20) }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    {{-- Panel pratinjau --}}
                    <div class="tab-content flex-grow-1" id="attachmentTabContent">
                        @foreach ($transaction->attachments as $index => $attachment)
                            <div
                                class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}"
                                id="attachment-{{ $attachment->id }}"
                                role="tabpanel"
                                aria-labelledby="attachment-{{ $attachment->id }}-tab"
                            >
                                @php
                                    $isImage = str_starts_with((string) $attachment->mime_type, 'image/');
                                    $isPdf = $attachment->mime_type === 'application/pdf';
                                    $previewUrl = route('attachments.show', $attachment);
                                @endphp

                                @if ($isImage)
                                    <div class="text-center" style="max-height: 420px; overflow: auto;">
                                        <img
                                            src="{{ $previewUrl }}"
                                            alt="Pratinjau bukti: {{ $attachment->original_name }}"
                                            class="img-fluid border rounded"
                                            style="max-height: 420px; object-fit: contain;"
                                        >
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                                        <a
                                            href="{{ $previewUrl }}"
                                            class="btn btn-primary"
                                            target="_blank"
                                            rel="noopener"
                                            aria-label="Buka gambar di tab baru"
                                        >
                                            <i class="bi bi-arrow-up-right-square me-1" aria-hidden="true"></i> Buka di Tab Baru
                                        </a>
                                        <a
                                            href="{{ $previewUrl }}"
                                            class="btn btn-outline-primary"
                                            download
                                            aria-label="Unduh bukti asli"
                                        >
                                            <i class="bi bi-download me-1" aria-hidden="true"></i> Unduh Asli
                                        </a>
                                    </div>

                                @elseif ($isPdf)
                                    <div class="ratio ratio-16x10" style="max-height: 480px;">
                                        <iframe
                                            src="{{ $previewUrl }}"
                                            class="w-100 rounded border"
                                            title="Pratinjau Bukti PDF: {{ $attachment->original_name }}"
                                            loading="lazy"
                                        ></iframe>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                                        <a
                                            href="{{ $previewUrl }}"
                                            class="btn btn-primary"
                                            target="_blank"
                                            rel="noopener"
                                            aria-label="Buka PDF di tab baru"
                                        >
                                            <i class="bi bi-arrow-up-right-square me-1" aria-hidden="true"></i> Buka di Tab Baru
                                        </a>
                                        <a
                                            href="{{ $previewUrl }}"
                                            class="btn btn-outline-primary"
                                            download
                                            aria-label="Unduh PDF asli"
                                        >
                                            <i class="bi bi-download me-1" aria-hidden="true"></i> Unduh Asli
                                        </a>
                                    </div>

                                @else
                                    <div class="text-center py-5">
                                        <i class="bi bi-file-earmark fs-1 text-body-secondary" aria-hidden="true"></i>
                                        <p class="mt-2 mb-1 fw-semibold">{{ $attachment->original_name }}</p>
                                        <p class="text-body-secondary small mb-3">
                                            Tipe berkas tidak didukung untuk pratinjau inline.
                                        </p>
                                        <a
                                            href="{{ $previewUrl }}"
                                            class="btn btn-primary"
                                            aria-label="Unduh {{ $attachment->original_name }}"
                                        >
                                            <i class="bi bi-download me-1" aria-hidden="true"></i> Unduh Berkas
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        @if ($transaction->attachments->isEmpty())
                            <div class="tab-pane fade show active" id="attachment-empty" role="tabpanel">
                                <x-empty-state
                                    icon="bi-paperclip"
                                    title="Belum ada bukti"
                                    message="Transaksi memerlukan minimal satu bukti sebelum dapat diajukan untuk verifikasi."
                                    class="py-5"
                                />
                            </div>
                        @endif
                    </div>

                    {{-- Dropzone untuk unggah bukti (hanya Bendahara, draft/ditolak) --}}
                    @can('upload', $transaction)
                        @if ($transaction->attachments->count() < 3)
                            <form
                                method="POST"
                                action="{{ route('attachments.store', $transaction) }}"
                                enctype="multipart/form-data"
                                class="dropzone mt-auto pt-3"
                                id="attachmentDropzone"
                            >
                                @csrf

                                <div class="dropzone-area border border-2 border-dashed rounded-3 p-4 text-center"
                                     style="background-color: var(--app-surface-subtle); cursor: pointer;"
                                     role="button"
                                     tabindex="0"
                                     aria-label="Area unggah bukti transaksi"
                                >
                                    <input
                                        type="file"
                                        name="file"
                                        id="attachmentFileInput"
                                        accept=".jpg,.jpeg,.png,.pdf"
                                        class="d-none"
                                        aria-label="Pilih berkas bukti transaksi"
                                        aria-describedby="dropzoneHint"
                                    >

                                    <i class="bi bi-cloud-upload fs-1 text-body-secondary mb-2" aria-hidden="true"></i>
                                    <p class="fw-semibold mb-1">Seret & lepas berkas di sini, atau klik untuk pilih</p>
                                    <p id="dropzoneHint" class="small text-body-secondary mb-3">
                                        Format: JPG, PNG, atau PDF · Maksimal 2 MB per berkas · Maksimal 3 berkas
                                    </p>

                                    @error('file')
                                        <div class="alert alert-danger py-2 mb-0" role="alert">
                                            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>

                                <div class="d-grid mt-3">
                                    <button type="submit" class="btn btn-success" id="attachmentSubmitBtn" disabled>
                                        <i class="bi bi-upload me-1" aria-hidden="true"></i> Unggah Bukti
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="alert alert-info mt-auto" role="status">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Maksimal 3 berkas per transaksi telah tercapai.
                            </div>
                        @endif
                    @else
                        <div class="alert alert-secondary mt-auto" role="status">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i>
                            Unggah bukti hanya dapat dilakukan oleh Bendahara pada transaksi draft atau ditolak.
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- Aksi di kolom kiri (sudah ada di atas, dipindahkan ke sini untuk layout 2 kolom) --}}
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

    @can('reject', $transaction)
        <x-confirm-reason-modal
            id="rejectTransactionModal"
            title="Tolak Transaksi"
            description="Transaksi akan dikembalikan ke Bendahara untuk diperbaiki. Alasan penolakan wajib diisi minimal 10 karakter dan tercatat pada jejak audit."
            :action="route('verifications.reject', $transaction)"
            field-label="Alasan Penolakan"
            :min-length="10"
            confirm-label="Tolak Transaksi"
            confirm-variant="danger"
        />
    @endcan

@push('scripts')
<script>
(function () {
    'use strict';

    // Dropzone interactions
    var dropzone = document.getElementById('attachmentDropzone');
    var fileInput = document.getElementById('attachmentFileInput');
    var submitBtn = document.getElementById('attachmentSubmitBtn');
    var dropzoneArea = dropzone?.querySelector('.dropzone-area');
    var selectedFile = null;

    function updateSubmitState() {
        if (submitBtn) {
            submitBtn.disabled = !selectedFile;
        }
        if (dropzoneArea && selectedFile) {
            dropzoneArea.classList.add('has-file');
            var nameEl = dropzoneArea.querySelector('.selected-filename');
            if (!nameEl) {
                nameEl = document.createElement('p');
                nameEl.className = 'selected-filename small text-primary mt-2 mb-0';
                dropzoneArea.appendChild(nameEl);
            }
            nameEl.textContent = 'Dipilih: ' + selectedFile.name + ' (' + formatBytes(selectedFile.size) + ')';
        } else if (dropzoneArea) {
            dropzoneArea.classList.remove('has-file');
            var nameEl = dropzoneArea.querySelector('.selected-filename');
            if (nameEl) nameEl.remove();
        }
    }

    function formatBytes(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
        return (bytes / 1024).toFixed(0) + ' KB';
    }

    if (dropzoneArea && fileInput) {
        ['dragenter', 'dragover'].forEach(function (evt) {
            dropzoneArea.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzoneArea.classList.add('drag-over');
            });
        });

        ['dragleave', 'drop'].forEach(function (evt) {
            dropzoneArea.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzoneArea.classList.remove('drag-over');
            });
        });

        dropzoneArea.addEventListener('drop', function (e) {
            var file = e.dataTransfer.files[0];
            if (file) {
                fileInput.files = e.dataTransfer.files;
                selectedFile = file;
                updateSubmitState();
            }
        });

        dropzoneArea.addEventListener('click', function () {
            fileInput.click();
        });

        dropzoneArea.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', function () {
            if (this.files.length) {
                selectedFile = this.files[0];
                updateSubmitState();
            }
        });
    }

    // Preview tab handling: update URL hash for deep linking
    document.querySelectorAll('#attachmentTabs button[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function (e) {
            var target = e.target.getAttribute('data-bs-target');
            if (target) {
                history.replaceState(null, '', target);
            }
        });
    });

    // Activate tab from URL hash on load
    if (window.location.hash) {
        var tabEl = document.querySelector('#attachmentTabs button[data-bs-target="' + window.location.hash + '"]');
        if (tabEl) {
            new bootstrap.Tab(tabEl).show();
        }
    }
})();
</script>
@endpush
</x-app-layout>
