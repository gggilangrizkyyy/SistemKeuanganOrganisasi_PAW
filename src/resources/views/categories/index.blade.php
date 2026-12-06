<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div>
                <h1 class="page-title">Kategori</h1>
                <p class="page-subtitle">Kelola kategori pemasukan dan pengeluaran</p>
            </div>

            @can('create', \App\Models\Category::class)
                <a href="{{ route('categories.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Kategori
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 fw-semibold mb-0">Daftar Kategori</h2>
            <span class="small text-body-secondary">{{ $categories->total() }} kategori</span>
        </div>

        @if ($categories->isEmpty())
            <x-empty-state
                icon="bi-tags"
                title="Belum ada kategori"
                message="Tambahkan kategori pemasukan atau pengeluaran terlebih dahulu."
            />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Transaksi</th>
                        <th scope="col">Dibuat oleh</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td>
                                <x-category-type-badge :type="$category->type" />
                            </td>
                            <td>
                                @if ($category->is_active)
                                    <span class="badge text-bg-success">
                                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Aktif
                                    </span>
                                @else
                                    <span class="badge text-bg-secondary">
                                        <i class="bi bi-pause-circle-fill me-1" aria-hidden="true"></i>Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="text-end tabular-nums">{{ $category->transactions_count }}</td>
                            <td>{{ $category->creator?->name ?? '—' }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    @can('update', $category)
                                        <a href="{{ route('categories.edit', $category) }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Ubah
                                        </a>
                                    @endcan

                                    @can('toggle', $category)
                                        <form method="POST" action="{{ route('categories.toggle', $category) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                @if ($category->is_active)
                                                    <i class="bi bi-pause-circle me-1" aria-hidden="true"></i> Nonaktifkan
                                                @else
                                                    <i class="bi bi-play-circle me-1" aria-hidden="true"></i> Aktifkan
                                                @endif
                                            </button>
                                        </form>
                                    @endcan

                                    @can('delete', $category)
                                        <form
                                            method="POST"
                                            action="{{ route('categories.destroy', $category) }}"
                                            class="d-inline"
                                            data-confirm="Hapus kategori {{ $category->name }}? Tindakan ini tidak dapat dibatalkan."
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-trash me-1" aria-hidden="true"></i> Hapus
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            @if ($categories->hasPages())
                <div class="card-body border-top">
                    {{ $categories->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
