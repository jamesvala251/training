<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id', 'college_name', 'city', 'state', 'degree', 'branch',
        'semester', 'graduation_year', 'preferred_program_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preferredProgram(): BelongsTo
    {
        return $this->belongsTo(InternshipProgram::class, 'preferred_program_id');
    }
}
