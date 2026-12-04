<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Tambah Kategori</h1>
            <p class="page-subtitle">Buat kategori baru untuk mengelompokkan transaksi</p>
        </div>
    </x-slot>

    @include('categories._form', [
        'action' => route('categories.store'),
        'method' => 'POST',
        'category' => null,
        'isUsed' => false,
        'typeOptions' => $typeOptions,
        'submitLabel' => 'Simpan Kategori',
    ])
</x-app-layout>
