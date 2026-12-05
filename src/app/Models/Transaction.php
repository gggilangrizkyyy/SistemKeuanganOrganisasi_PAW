<?php

namespace App\Models;

use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_PEMASUKAN = 'pemasukan';

    public const TYPE_PENGELUARAN = 'pengeluaran';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_DITOLAK = 'ditolak';

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return [self::TYPE_PEMASUKAN, self::TYPE_PENGELUARAN];
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_MENUNGGU_VERIFIKASI,
            self::STATUS_TERVERIFIKASI,
            self::STATUS_DITOLAK,
        ];
    }

    /**
     * Label jenis untuk form, filter, dan tabel.
     *
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_PEMASUKAN => 'Pemasukan',
            self::TYPE_PENGELUARAN => 'Pengeluaran',
        ];
    }

    /**
     * Label status untuk filter dan riwayat.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
            self::STATUS_TERVERIFIKASI => 'Terverifikasi',
            self::STATUS_DITOLAK => 'Ditolak',
        ];
    }

    /**
     * Nilai yang dicatat pada audit log (BR-05, BR-11).
     *
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'category_id' => $this->category_id,
            'type' => $this->type,
            'amount' => (string) $this->amount,
            'transaction_date' => $this->transaction_date?->toDateString(),
            'description' => $this->description,
            'status' => $this->status,
        ];
    }

    /**
     * Konteks sementara untuk Observer: pelaku dan alasan perubahan.
     * Tidak disimpan sebagai kolom; diisi tepat sebelum save().
     */
    public ?User $auditUser = null;

    public ?string $auditReason = null;

    /**
     * Snapshot atribut sebelum perubahan, diisi Observer pada event updating.
     *
     * @var array<string, mixed>|null
     */
    public ?array $auditOldValues = null;

    /**
     * Tandai pelaku (dan alasan) agar Observer menulis jejak audit.
     */
    public function withAudit(User $user, ?string $reason = null): static
    {
        $this->auditUser = $user;
        $this->auditReason = $reason;

        return $this;
    }

    /**
     * Snapshot nilai sebelum perubahan (dipakai Observer).
     *
     * @return array<string, mixed>
     */
    public function originalAuditSnapshot(): array
    {
        $date = $this->getOriginal('transaction_date');

        return [
            'category_id' => $this->getOriginal('category_id'),
            'type' => $this->getOriginal('type'),
            'amount' => (string) $this->getOriginal('amount'),
            'transaction_date' => $date?->toDateString(),
            'description' => $this->getOriginal('description'),
            'status' => $this->getOriginal('status'),
        ];
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'type',
        'amount',
        'transaction_date',
        'description',
        'status',
        'rejection_reason',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
            'verified_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<TransactionAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TransactionAttachment::class);
    }

    /**
     * @return HasMany<TransactionAuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(TransactionAuditLog::class);
    }

    /**
     * Transaksi yang ikut dihitung dalam saldo (BR-04).
     *
     * @param  Builder<Transaction>  $query
     */
    public function scopeVerified(Builder $query): void
    {
        $query->where('status', self::STATUS_TERVERIFIKASI);
    }

    /**
     * Antrean verifikasi Ketua/Pengawas.
     *
     * @param  Builder<Transaction>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_MENUNGGU_VERIFIKASI);
    }

    /**
     * @param  Builder<Transaction>  $query
     */
    public function scopeDraft(Builder $query): void
    {
        $query->where('status', self::STATUS_DRAFT);
    }

    /**
     * @param  Builder<Transaction>  $query
     */
    public function scopeRejected(Builder $query): void
    {
        $query->where('status', self::STATUS_DITOLAK);
    }

    /**
     * Filter rentang tanggal inklusif.
     *
     * @param  Builder<Transaction>  $query
     */
    public function scopeByPeriod(Builder $query, Carbon|string $start, Carbon|string $end): void
    {
        $query->whereDate('transaction_date', '>=', Carbon::parse($start)->toDateString())
            ->whereDate('transaction_date', '<=', Carbon::parse($end)->toDateString());
    }

    /**
     * @param  Builder<Transaction>  $query
     */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }

    /**
     * Saldo organisasi: pemasukan terverifikasi - pengeluaran terverifikasi.
     * Soft-deleted otomatis dikecualikan oleh SoftDeletes (BR-04).
     */
    public static function balance(): float
    {
        $income = (float) static::query()
            ->verified()
            ->where('type', self::TYPE_PEMASUKAN)
            ->sum('amount');

        $expense = (float) static::query()
            ->verified()
            ->where('type', self::TYPE_PENGELUARAN)
            ->sum('amount');

        return $income - $expense;
    }
}
