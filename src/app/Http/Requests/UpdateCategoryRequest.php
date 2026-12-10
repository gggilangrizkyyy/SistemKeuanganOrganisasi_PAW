<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof Category
            && ($this->user()?->can('update', $category) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', $this->uniqueNameRule()],
            'type' => ['required', Rule::in(Category::types())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $category = $this->route('category');

            if (! $category instanceof Category) {
                return;
            }

            $newType = $this->input('type');

            if (
                is_string($newType)
                && $newType !== $category->type
                && $category->transactions()->withTrashed()->exists()
            ) {
                $validator->errors()->add(
                    'type',
                    'Jenis kategori tidak dapat diubah karena sudah dipakai transaksi.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama kategori',
            'type' => 'Jenis kategori',
        ];
    }

    /**
     * Unik per jenis tanpa membedakan huruf besar/kecil, kecuali dirinya (BR-06).
     */
    private function uniqueNameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $type = is_string($this->input('type')) ? $this->input('type') : '';
            $name = is_string($value) ? $value : '';

            $query = Category::query()
                ->where('type', $type)
                ->whereRaw('LOWER(name) = LOWER(?)', [$name]);

            $category = $this->route('category');

            if ($category instanceof Category) {
                $query->whereKeyNot($category->getKey());
            }

            if ($query->exists()) {
                $fail('Nama kategori sudah dipakai pada jenis ini.');
            }
        };
    }
}
