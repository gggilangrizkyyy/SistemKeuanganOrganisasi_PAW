@props([
    'id',
    'title',
    'description' => null,
    'action',
    'method' => 'POST',
    'field' => 'reason',
    'fieldLabel' => 'Alasan',
    'minLength' => 10,
    'confirmLabel' => 'Konfirmasi',
    'confirmVariant' => 'danger',
    'cancelLabel' => 'Batal',
])

<div
    class="modal fade"
    id="{{ $id }}"
    tabindex="-1"
    aria-labelledby="{{ $id }}Label"
    @if ($description) aria-describedby="{{ $id }}Description" @endif
    aria-hidden="true"
    data-reason-modal
    data-min-length="{{ (int) $minLength }}"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ $action }}">
                @csrf
                @if (strtoupper($method) !== 'POST')
                    @method($method)
                @endif

                <div class="modal-header">
                    <h2 class="modal-title h5" id="{{ $id }}Label">{{ $title }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>

                <div class="modal-body">
                    @if ($description)
                        <p id="{{ $id }}Description" class="text-body-secondary">{{ $description }}</p>
                    @endif

                    {{ $slot }}

                    <label for="{{ $id }}Reason" class="form-label">
                        {{ $fieldLabel }}
                        <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <textarea
                        id="{{ $id }}Reason"
                        name="{{ $field }}"
                        rows="3"
                        class="form-control @error($field) is-invalid @enderror"
                        minlength="{{ (int) $minLength }}"
                        required
                        data-reason-input
                        aria-describedby="{{ $id }}Help {{ $id }}Counter"
                    >{{ old($field) }}</textarea>

                    @error($field)
                        <div class="invalid-feedback" role="alert" aria-live="polite">{{ $message }}</div>
                    @enderror

                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-2">
                        <div id="{{ $id }}Help" class="form-text">
                            Minimal {{ (int) $minLength }} karakter.
                        </div>
                        <div id="{{ $id }}Counter" class="form-text tabular-nums" data-reason-counter aria-live="polite">
                            0 / {{ (int) $minLength }} karakter minimal
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        {{ $cancelLabel }}
                    </button>
                    <button type="submit" class="btn btn-{{ $confirmVariant }}" data-reason-submit disabled>
                        {{ $confirmLabel }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
