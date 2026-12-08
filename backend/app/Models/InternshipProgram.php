<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipProgram extends Model
{
    protected $fillable = [
        'title', 'slug', 'summary', 'description', 'duration_weeks', 'skills',
        'outcomes', 'project_details', 'prerequisites', 'fee', 'icon', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'outcomes' => 'array',
            'is_active' => 'boolean',
            'fee' => 'float',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InternshipBatch::class, 'program_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(WeeklyModule::class, 'program_id');
    }
}
