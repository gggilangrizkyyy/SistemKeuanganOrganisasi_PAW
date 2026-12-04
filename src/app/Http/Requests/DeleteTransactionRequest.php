<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            && ($this->user()?->can('delete', $transaction) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $transaction = $this->route('transaction');
        $requiresReason = $transaction instanceof Transaction
            && $transaction->status === Transaction::STATUS_TERVERIFIKASI;

        return [
            'reason' => [
                'nullable',
                'string',
                'min:10',
                'max:1000',
                Rule::requiredIf($requiresReason),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penghapusan wajib diisi untuk transaksi terverifikasi.',
            'reason.min' => 'Alasan penghapusan minimal 10 karakter.',
            'reason.max' => 'Alasan penghapusan tidak boleh lebih dari 1000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => 'Alasan penghapusan',
        ];
    }
}
