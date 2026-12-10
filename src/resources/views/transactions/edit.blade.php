<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Ubah {{ $typeLabel }}</h1>
            <p class="page-subtitle">Perbarui data transaksi. Jenis transaksi tidak dapat diubah.</p>
        </div>
    </x-slot>

    @include('transactions._form', [
        'action' => route('transactions.update', $transaction),
        'method' => 'PUT',
        'submitLabel' => $transaction->status === \App\Models\Transaction::STATUS_TERVERIFIKASI
            ? 'Simpan dan Ajukan Ulang'
            : 'Simpan Perubahan',
    ])
</x-app-layout>
