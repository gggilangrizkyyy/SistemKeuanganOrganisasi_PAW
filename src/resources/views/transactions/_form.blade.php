@php
    $requiresReason = $transaction?->status === \App\Models\Transaction::STATUS_TERVERIFIKASI;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    novalidate
    @if ($requiresReason) data-reason-form data-min-length="10" @endif
>
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <input type="hidden" name="type" value="{{ $type }}">

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h6 fw-semibold mb-0">Data Transaksi</h2>
            <x-category-type-badge :type="$type" />
        </div>

        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <x-form.field
                        name="transaction_date"
                        type="date"
                        label="Tanggal"
                        :value="$transaction?->transaction_date?->toDateString()"
                        :max="$today"
                        hint="Tidak boleh melebihi hari ini."
                        required
                        autofocus
                    />
                </div>

                <div class="col-12 col-md-7">
                    <x-form.select
                        name="category_id"
                        label="Kategori"
                        :options="$categoryOptions"
                        :selected="$transaction?->category_id"
                        placeholder="Pilih kategori {{ strtolower($typeLabel) }}"
                        hint="Hanya kategori aktif berjenis {{ strtolower($typeLabel) }} yang ditampilkan."
                        required
                    />
                </div>

                <div class="col-12 col-md-5">
                    <x-form.amount
                        name="amount"
                        label="Nominal"
                        :value="$transaction?->amount"
                        hint="Nominal harus lebih dari 0."
                        required
                    />
                </div>

                <div class="col-12">
                    <x-form.textarea
                        name="description"
                        label="Keterangan"
                        :value="$transaction?->description"
                        maxlength="255"
                        rows="3"
                        placeholder="Contoh: Iuran anggota bulan Oktober"
                        hint="Maksimal 255 karakter."
                        required
                    />
                </div>
            </div>

            @if ($requiresReason)
                <div class="alert alert-warning mt-4 mb-0" role="alert">
                    <div class="d-flex gap-2">
                        <i class="bi bi-exclamation-triangle-fill mt-1" aria-hidden="true"></i>
                        <div>
                            <strong>Transaksi ini sudah terverifikasi.</strong>
                            Setiap perubahan wajib disertai alasan, dicatat pada jejak audit, dan
                            transaksi akan kembali berstatus <em>menunggu verifikasi</em> sampai
                            disetujui ulang oleh Ketua/Pengawas.
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <label for="reason" class="form-label">
                        Alasan Perubahan
                        <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="3"
                        class="form-control @error('reason') is-invalid @enderror"
                        minlength="10"
                        maxlength="1000"
                        required
                        data-reason-input
                        aria-describedby="reasonHint reasonCounter"
                    >{{ old('reason') }}</textarea>

                    @error('reason')
                        <div class="invalid-feedback" role="alert" aria-live="polite">{{ $message }}</div>
                    @enderror

                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-2">
                        <div id="reasonHint" class="form-text">
                            Jelaskan apa yang diubah dan mengapa, minimal 10 karakter.
                        </div>
                        <div id="reasonCounter" class="form-text tabular-nums" data-reason-counter aria-live="polite">
                            0 / 10 karakter minimal
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="card-footer d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary" @if ($requiresReason) data-reason-submit @endif>
                <i class="bi bi-save me-1" aria-hidden="true"></i> {{ $submitLabel }}
            </button>
            <a href="{{ $transaction ? route('transactions.show', $transaction) : route('transactions.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Batal
            </a>
        </div>
    </div>
</form>
