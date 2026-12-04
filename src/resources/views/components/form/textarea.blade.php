@props([
    'name',
    'label',
    'value' => null,
    'rows' => 3,
    'hint' => null,
    'required' => false,
    'placeholder' => null,
    'maxlength' => null,
    'minlength' => null,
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

    <textarea
        id="{{ $fieldId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        class="form-control @error($name) is-invalid @enderror"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($maxlength) maxlength="{{ $maxlength }}" @endif
        @if ($minlength) minlength="{{ $minlength }}" @endif
        @if ($required) required @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    >{{ old($name, $value) }}</textarea>

    @if ($hint)
        <div id="{{ $fieldId }}-hint" class="form-text">{{ $hint }}</div>
    @endif

    @error($name)
        <div id="{{ $fieldId }}-error" class="invalid-feedback" role="alert" aria-live="polite">
            {{ $message }}
        </div>
    @enderror
</div>
