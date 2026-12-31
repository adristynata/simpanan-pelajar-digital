<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'name',
        'grade_level',
        'academic_year',
    ];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
