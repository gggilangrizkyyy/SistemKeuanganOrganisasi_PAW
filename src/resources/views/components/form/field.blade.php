@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => null,
    'autocomplete' => null,
    'inputmode' => null,
    'maxlength' => null,
    'min' => null,
    'max' => null,
    'autofocus' => false,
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

    <input
        id="{{ $fieldId }}"
        type="{{ $type }}"
        name="{{ $name }}"
        value="{{ old($name, $value) }}"
        class="form-control @error($name) is-invalid @enderror"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($maxlength) maxlength="{{ $maxlength }}" @endif
        @if ($min !== null) min="{{ $min }}" @endif
        @if ($max !== null) max="{{ $max }}" @endif
        @if ($required) required @endif
        @if ($autofocus) autofocus @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    >

    @if ($hint)
        <div id="{{ $fieldId }}-hint" class="form-text">{{ $hint }}</div>
    @endif

    @error($name)
        <div id="{{ $fieldId }}-error" class="invalid-feedback" role="alert" aria-live="polite">
            {{ $message }}
        </div>
    @enderror
</div>
