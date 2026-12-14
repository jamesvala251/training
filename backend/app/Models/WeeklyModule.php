<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeeklyModule extends Model
{
    protected $fillable = ['program_id', 'batch_id', 'week_number', 'month_number', 'title', 'description'];

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class, 'module_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'module_id')->orderBy('position');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(InternshipProgram::class, 'program_id');
    }
}
