<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Tambah {{ $typeLabel }}</h1>
            <p class="page-subtitle">
                Transaksi disimpan sebagai draft dan belum memengaruhi saldo sampai diverifikasi.
            </p>
        </div>
    </x-slot>

    @include('transactions._form', [
        'action' => route('transactions.store'),
        'method' => 'POST',
        'transaction' => null,
        'submitLabel' => 'Simpan sebagai Draft',
    ])
</x-app-layout>
