<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends StoreTransactionRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            && ($this->user()?->can('update', $transaction) ?? false);
    }

    /**
     * Jenis transaksi terkunci agar kategori tetap konsisten (BR-02).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $transaction = $this->route('transaction');
        $type = $transaction instanceof Transaction ? $transaction->type : $this->input('type');

        return [
            'type' => ['required', Rule::in(Transaction::types()), Rule::in([$type])],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('type', $type)
                    ->where(function ($query) use ($transaction) {
                        $query->where('is_active', true);

                        if ($transaction instanceof Transaction) {
                            // Kategori nonaktif tetap boleh dipertahankan pada data lama.
                            $query->orWhere('id', $transaction->category_id);
                        }
                    }),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:255'],
            'reason' => [
                'nullable',
                'string',
                'min:10',
                'max:1000',
                Rule::requiredIf(
                    fn (): bool => $transaction instanceof Transaction
                        && $transaction->status === Transaction::STATUS_TERVERIFIKASI,
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'reason.required' => 'Alasan perubahan wajib diisi untuk transaksi terverifikasi.',
            'reason.min' => 'Alasan perubahan minimal 10 karakter.',
            'reason.max' => 'Alasan perubahan tidak boleh lebih dari 1000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'reason' => 'Alasan perubahan',
        ];
    }
}
