@props(['caption' => null])

<div class="table-responsive">
    <table {{ $attributes->merge(['class' => 'table table-hover align-middle']) }}>
        @if ($caption)
            <caption>{{ $caption }}</caption>
        @endif

        {{ $slot }}
    </table>
</div>
