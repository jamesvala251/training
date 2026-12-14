<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    protected $fillable = [
        'module_id', 'position', 'title', 'introduction', 'objectives', 'body',
        'summary', 'checks', 'published', 'reading_minutes',
    ];

    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'checks' => 'array',
            'published' => 'boolean',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(WeeklyModule::class, 'module_id');
    }

    public function completions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }
}
