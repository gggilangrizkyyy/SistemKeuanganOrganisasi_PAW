<form method="POST" action="{{ $action }}" novalidate>
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <div class="card">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12">
                    <x-form.field
                        name="name"
                        label="Nama Kategori"
                        :value="$category?->name"
                        hint="Maksimal 100 karakter. Nama harus unik per jenis."
                        maxlength="100"
                        required
                        autofocus
                    />
                </div>

                <div class="col-12 col-md-6">
                    @if ($isUsed)
                        <label class="form-label">Jenis Kategori</label>
                        <input type="hidden" name="type" value="{{ $category->type }}">
                        <div class="form-control-plaintext py-1">
                            <x-category-type-badge :type="$category->type" />
                        </div>
                        <div class="form-text">
                            Jenis tidak dapat diubah karena kategori sudah dipakai transaksi.
                        </div>

                        @error('type')
                            <div class="text-danger small mt-1" role="alert" aria-live="polite">{{ $message }}</div>
                        @enderror
                    @else
                        <x-form.select
                            name="type"
                            label="Jenis Kategori"
                            :options="$typeOptions"
                            :selected="$category?->type"
                            placeholder="Pilih jenis kategori"
                            hint="Jenis menentukan kategori ini muncul pada form pemasukan atau pengeluaran."
                            required
                        />
                    @endif
                </div>
            </div>
        </div>

        <div class="card-footer d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1" aria-hidden="true"></i> {{ $submitLabel }}
            </button>
            <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Batal
            </a>
        </div>
    </div>
</form>
