@props(['size' => 36])

<span
    {{ $attributes->merge(['class' => 'app-monogram']) }}
    style="--monogram-size: {{ (int) $size }}px;"
    aria-hidden="true"
>Y</span>
