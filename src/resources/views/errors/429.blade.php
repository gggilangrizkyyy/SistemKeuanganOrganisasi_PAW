<x-guest-layout title="Terlalu Banyak Percobaan — Kas HIMATIF">
    <div class="text-center" role="alert" aria-live="assertive">
        <i class="bi bi-shield-exclamation text-warning" style="font-size: 2.5rem;" aria-hidden="true"></i>
        <h2 class="h5 fw-semibold mt-3 mb-2">Terlalu banyak percobaan masuk</h2>
        <p class="text-body-secondary mb-4">
            {{ $exception?->getMessage() ?: 'Silakan tunggu sebentar sebelum mencoba lagi.' }}
        </p>
        <a href="{{ route('login') }}" class="btn btn-primary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke halaman masuk
        </a>
    </div>
</x-guest-layout>
