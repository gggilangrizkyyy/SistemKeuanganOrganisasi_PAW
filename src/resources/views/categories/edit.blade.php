<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Ubah Kategori</h1>
            <p class="page-subtitle">Perbarui nama atau jenis kategori</p>
        </div>
    </x-slot>

    @include('categories._form', [
        'action' => route('categories.update', $category),
        'method' => 'PUT',
        'category' => $category,
        'isUsed' => $isUsed,
        'typeOptions' => $typeOptions,
        'submitLabel' => 'Simpan Perubahan',
    ])
</x-app-layout>
