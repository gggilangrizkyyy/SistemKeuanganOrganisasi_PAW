@props([
    'id' => 'filterBar',
    'title' => 'Filter & Pencarian',
    'action' => null,
    'method' => 'GET',
])

<div {{ $attributes->merge(['class' => 'card filter-bar mb-3']) }}>
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <h2 class="h6 fw-semibold mb-0">{{ $title }}</h2>

            <button
                class="btn btn-outline-secondary btn-sm d-lg-none"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#{{ $id }}"
                aria-expanded="false"
                aria-controls="{{ $id }}"
            >
                <i class="bi bi-funnel me-1" aria-hidden="true"></i> Filter
            </button>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger mt-3 mb-0" role="alert">
                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <div class="collapse d-lg-block mt-3 mt-lg-2" id="{{ $id }}">
            @if ($action)
                <form method="{{ $method }}" action="{{ $action }}" role="search" novalidate>
                    <div class="row g-3 align-items-end">
                        {{ $slot }}
                    </div>
                </form>
            @else
                <div class="row g-3 align-items-end">
                    {{ $slot }}
                </div>
            @endif
        </div>
    </div>
</div>
