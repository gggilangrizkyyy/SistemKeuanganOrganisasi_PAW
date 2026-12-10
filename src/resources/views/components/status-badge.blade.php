@props(['status'])

@php
    $badges = [
        'draft' => [
            'label' => 'Draft',
            'icon' => 'bi-pencil-square',
            'class' => 'badge-status--draft',
        ],
        'menunggu_verifikasi' => [
            'label' => 'Menunggu Verifikasi',
            'icon' => 'bi-hourglass-split',
            'class' => 'badge-status--pending',
        ],
        'terverifikasi' => [
            'label' => 'Terverifikasi',
            'icon' => 'bi-check-circle-fill',
            'class' => 'badge-status--verified',
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'icon' => 'bi-x-circle-fill',
            'class' => 'badge-status--rejected',
        ],
    ];

    $badge = $badges[$status] ?? [
        'label' => ucfirst(str_replace('_', ' ', (string) $status)),
        'icon' => 'bi-question-circle',
        'class' => 'badge-status--draft',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'badge-status '.$badge['class']]) }}>
    <i class="bi {{ $badge['icon'] }}" aria-hidden="true"></i>
    <span>{{ $badge['label'] }}</span>
</span>
