<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferLetter extends Model
{
    protected $fillable = [
        'enrollment_id', 'user_id', 'program_id', 'reference_no', 'issue_date',
        'start_date', 'end_date', 'fee', 'file_path', 'issued_by', 'reissue_reason',
        'supersedes_id', 'superseded_at', 'current_enrollment_guard',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'fee' => 'float',
            'superseded_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(InternshipProgram::class, 'program_id');
    }

    public function isCurrent(): bool
    {
        return $this->superseded_at === null;
    }
}
