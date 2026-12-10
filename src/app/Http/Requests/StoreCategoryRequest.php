<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Category::class) ?? false;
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
     * Unik per jenis tanpa membedakan huruf besar/kecil (BR-06).
     */
    private function uniqueNameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $type = is_string($this->input('type')) ? $this->input('type') : '';
            $name = is_string($value) ? $value : '';

            $exists = Category::query()
                ->where('type', $type)
                ->whereRaw('LOWER(name) = LOWER(?)', [$name])
                ->exists();

            if ($exists) {
                $fail('Nama kategori sudah dipakai pada jenis ini.');
            }
        };
    }
}
