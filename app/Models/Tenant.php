<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\SchoolLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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
        'theme_id',
        'event_date',
    ];

    protected function casts(): array
    {
        return [
            'level' => SchoolLevel::class,
            'is_active' => 'boolean',
            'event_date' => 'date',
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

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function activeTheme(): ?Theme
    {
        return $this->theme()->where('is_active', true)->first() ?? Theme::defaultTheme();
    }

    public function themeStartsAt(): ?Carbon
    {
        return $this->event_date?->copy()->subDays(7)->startOfDay();
    }

    public function themeEndsAt(): ?Carbon
    {
        return $this->event_date?->copy()->endOfDay();
    }
}
