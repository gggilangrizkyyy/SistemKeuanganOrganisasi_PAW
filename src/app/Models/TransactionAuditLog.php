<?php

namespace App\Models;

use App\Support\Formatters;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionAuditLog extends Model
{
    use HasFactory;

    public const ACTION_UPDATED = 'updated';

    public const ACTION_DELETED = 'deleted';

    public const ACTION_SUBMITTED = 'submitted';

    public const ACTION_VERIFIED = 'verified';

    public const ACTION_REJECTED = 'rejected';

    /**
     * Tabel hanya-tambah: tidak ada updated_at (PRD 10.1).
     */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'user_id',
        'action',
        'old_values',
        'new_values',
        'reason',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Isi created_at otomatis karena timestamps Eloquent dimatikan.
     */
    protected static function booted(): void
    {
        static::creating(function (self $log) {
            $log->created_at ??= now();
        });
    }

    /**
     * @return array<string, string>
     */
    public static function actionLabels(): array
    {
        return [
            self::ACTION_UPDATED => 'Diubah',
            self::ACTION_DELETED => 'Dihapus',
            self::ACTION_SUBMITTED => 'Diajukan verifikasi',
            self::ACTION_VERIFIED => 'Diverifikasi',
            self::ACTION_REJECTED => 'Ditolak',
        ];
    }

    public function getActionLabelAttribute(): string
    {
        return self::actionLabels()[$this->action] ?? ucfirst((string) $this->action);
    }

    /**
     * Ringkasan perubahan yang mudah ditampilkan di halaman detail.
     *
     * @return list<array{label: string, old: string, new: string}>
     */
    public function changes(): array
    {
        $old = $this->old_values ?? [];
        $new = $this->new_values ?? [];
        $changes = [];

        foreach (['amount', 'transaction_date', 'description', 'status'] as $key) {
            $before = $old[$key] ?? null;
            $after = $new[$key] ?? null;

            if ((string) $before === (string) $after) {
                continue;
            }

            $changes[] = [
                'label' => match ($key) {
                    'amount' => 'Nominal',
                    'transaction_date' => 'Tanggal',
                    'description' => 'Keterangan',
                    'status' => 'Status',
                },
                'old' => $this->formatChangeValue($key, $before),
                'new' => $this->formatChangeValue($key, $after),
            ];
        }

        return $changes;
    }

    private function formatChangeValue(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($key) {
            'amount' => Formatters::rupiah((string) $value),
            'transaction_date' => Formatters::date((string) $value),
            'status' => Transaction::statusLabels()[$value] ?? (string) $value,
            default => (string) $value,
        };
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
