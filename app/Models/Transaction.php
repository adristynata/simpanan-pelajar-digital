<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use RuntimeException;

class Transaction extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'reversal_of_id',
        'savings_account_id',
        'student_id',
        'recorded_by',
        'reference_number',
        'idempotency_key',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'notes',
        'transacted_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'transacted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Financial transactions are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('Financial transactions are append-only and cannot be deleted.');
        });
    }

    public function savingsAccount(): BelongsTo
    {
        return $this->belongsTo(SavingsAccount::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversedBy(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    public function isReversal(): bool
    {
        return $this->reversal_of_id !== null;
    }

    public function isReversed(): bool
    {
        return self::query()->where('reversal_of_id', $this->id)->exists();
    }

    /**
     * Terapkan filter laporan/riwayat transaksi yang sudah tervalidasi.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['from'] ?? null, fn (Builder $q, $d) => $q->where('transacted_at', '>=', $d.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $q, $d) => $q->where('transacted_at', '<=', $d.' 23:59:59'))
            ->when($filters['type'] ?? null, fn (Builder $q, $type) => $type === 'koreksi'
                ? $q->whereNotNull('reversal_of_id')
                : $q->where('type', $type)->whereNull('reversal_of_id'))
            ->when($filters['student_id'] ?? null, fn (Builder $q, $studentId) => $q->where('student_id', $studentId));
    }
}
