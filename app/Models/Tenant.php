<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\SchoolLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'school_code',
        'npsn',
        'level',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => SchoolLevel::class,
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function adminTenants(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::AdminTenant->value);
    }
}
