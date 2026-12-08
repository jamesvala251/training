<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $fillable = [
        'program_id', 'batch_id', 'week_number', 'title', 'description',
        'instructions', 'attachment', 'deadline', 'total_marks', 'criteria',
    ];

    protected function casts(): array
    {
        return ['deadline' => 'date'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InternshipBatch::class, 'batch_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
