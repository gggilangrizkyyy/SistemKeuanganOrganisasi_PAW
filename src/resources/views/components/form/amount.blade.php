@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'required' => false,
    'min' => '0.01',
    'step' => '0.01',
    'id' => null,
])

@php
    $fieldId = $id ?? $name;
    $hasError = $errors->has($name);
    $describedBy = collect([
        $hint ? $fieldId.'-hint' : null,
        $hasError ? $fieldId.'-error' : null,
    ])->filter()->implode(' ');
@endphp

<div {{ $attributes->merge(['class' => 'mb-3']) }}>
    <label for="{{ $fieldId }}" class="form-label">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <div class="input-group has-validation">
        <span class="input-group-text">Rp</span>
        <input
            id="{{ $fieldId }}"
            type="number"
            name="{{ $name }}"
            value="{{ old($name, $value) }}"
            class="form-control text-end tabular-nums @error($name) is-invalid @enderror"
            inputmode="decimal"
            min="{{ $min }}"
            step="{{ $step }}"
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        >

        @error($name)
            <div id="{{ $fieldId }}-error" class="invalid-feedback" role="alert" aria-live="polite">
                {{ $message }}
            </div>
        @enderror
    </div>

    @if ($hint)
        <div id="{{ $fieldId }}-hint" class="form-text">{{ $hint }}</div>
    @endif
</div>
