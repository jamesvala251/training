<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipProgram extends Model
{
    protected $fillable = [
        'title', 'slug', 'summary', 'description', 'duration_weeks', 'duration_days',
        'delivery_mode', 'skills', 'outcomes', 'project_details', 'prerequisites', 'fee', 'icon', 'is_active',
        'require_lessons', 'require_assessments',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'outcomes' => 'array',
            'is_active' => 'boolean',
            'require_lessons' => 'boolean',
            'require_assessments' => 'boolean',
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

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'program_id');
    }

    public function months(): HasMany
    {
        return $this->hasMany(ProgramMonth::class, 'program_id');
    }

    public function durationLabel(): string
    {
        $days = (int) ($this->duration_days ?: ($this->duration_weeks * 7));
        if ($days >= 80 && $days <= 100) {
            return 'three months';
        }

        return $days.' days';
    }
}
