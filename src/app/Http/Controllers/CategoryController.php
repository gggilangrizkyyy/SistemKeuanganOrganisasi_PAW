<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::query()
            ->with('creator')
            // Hitung juga transaksi soft-deleted (BR-06).
            ->withCount(['transactions as transactions_count' => fn ($query) => $query->withTrashed()])
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(15);

        return view('categories.index', compact('categories'));
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('categories.create', [
            'typeOptions' => Category::typeLabels(),
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Category::query()->create([
            ...$request->validated(),
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('categories.index')
            ->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('categories.edit', [
            'category' => $category,
            'isUsed' => $category->transactions()->withTrashed()->exists(),
            'typeOptions' => Category::typeLabels(),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $category->update($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        if ($category->transactions()->withTrashed()->exists()) {
            return back()->with(
                'error',
                'Kategori "'.$category->name.'" tidak dapat dihapus karena sudah dipakai transaksi. '.
                'Nonaktifkan kategori ini sebagai gantinya.',
            );
        }

        try {
            $category->delete();
        } catch (QueryException) {
            return back()->with(
                'error',
                'Kategori "'.$category->name.'" tidak dapat dihapus karena masih terhubung dengan data lain. '.
                'Nonaktifkan kategori ini sebagai gantinya.',
            );
        }

        return redirect()
            ->route('categories.index')
            ->with('status', 'Kategori "'.$category->name.'" berhasil dihapus.');
    }

    public function toggle(Category $category): RedirectResponse
    {
        $this->authorize('toggle', $category);

        $category->update(['is_active' => ! $category->is_active]);

        return back()->with(
            'status',
            $category->is_active
                ? 'Kategori "'.$category->name.'" berhasil diaktifkan.'
                : 'Kategori "'.$category->name.'" berhasil dinonaktifkan.',
        );
    }
}
