<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UploadAttachmentRequest extends FormRequest
{
    /**
     * Allowed extensions and their MIME types.
     */
    private const ALLOWED = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ];

    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            && ($this->user()?->can('upload', $transaction) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $transaction = $this->route('transaction');
        $currentCount = $transaction instanceof Transaction ? $transaction->attachments()->count() : 0;

        return [
            'file' => [
                'required',
                'file',
                'max:2048', // 2 MB
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value->isValid()) {
                        $fail('Berkas tidak valid atau kosong.');

                        return;
                    }

                    $extension = strtolower($value->getClientOriginalExtension());
                    $mimeType = $value->getMimeType();

                    if (! isset(self::ALLOWED[$extension])) {
                        $fail('Format tidak diizinkan. Hanya JPG, PNG, dan PDF.');

                        return;
                    }

                    $expectedMime = self::ALLOWED[$extension];
                    if ($mimeType !== $expectedMime) {
                        $fail('Tipe berkas tidak cocok dengan ekstensi. Berkas dicurigakan.');

                        return;
                    }

                    // Deteksi ekstensi ganda (mis. .php.jpg)
                    $originalName = $value->getClientOriginalName();
                    $parts = explode('.', $originalName);
                    if (count($parts) > 2) {
                        $penultimate = strtolower($parts[count($parts) - 2]);
                        if (in_array($penultimate, ['php', 'exe', 'svg', 'js', 'html', 'sh', 'bat'], true)) {
                            $fail('Nama berkas mencurigakan (ekstensi ganda).');

                            return;
                        }
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas bukti terlebih dahulu.',
            'file.file' => 'Data yang dikirim bukan berkas.',
            'file.max' => 'Ukuran berkas melebihi batas maksimal 2 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'Bukti transaksi',
        ];
    }

    /**
     * Validasi tambahan: maksimal 3 berkas per transaksi.
     */
    public function withValidator($validator): void
    {
        $transaction = $this->route('transaction');

        if ($transaction instanceof Transaction) {
            $validator->after(function ($validator) use ($transaction) {
                if ($transaction->attachments()->count() >= 3) {
                    $validator->errors()->add(
                        'file',
                        'Maksimal 3 berkas bukti per transaksi.',
                    );
                }
            });
        }
    }
}
