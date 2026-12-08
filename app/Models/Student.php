<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use BelongsToTenant, HasFactory;

        protected $fillable = [
        'school_class_id',
        'nis',
        'full_name',
        'nisn',
        'phone',
        'parent_name',
        'parent_phone',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'nisn' => 'encrypted',
            'phone' => 'encrypted',
            'parent_name' => 'encrypted',
            'parent_phone' => 'encrypted',
            'address' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function savingsAccount(): HasOne
    {
        return $this->hasOne(SavingsAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
