<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    protected $fillable = [
        'user_id', 'program_id', 'batch_id', 'status', 'payment_status',
        'progress_percent', 'start_date', 'end_date', 'recommended_at', 'recommendation_note',
        'early_completion_authorized_at', 'early_completion_reason', 'completion_approved_at', 'completion_approved_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'recommended_at' => 'datetime',
            'early_completion_authorized_at' => 'datetime',
            'completion_approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(InternshipProgram::class, 'program_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InternshipBatch::class, 'batch_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(ProjectSubmission::class);
    }

    public function offerLetters(): HasMany
    {
        return $this->hasMany(OfferLetter::class);
    }
}
