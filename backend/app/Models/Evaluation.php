<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = [
        'mentor_id', 'user_id', 'enrollment_id', 'subject_type', 'subject_id',
        'marks', 'comments', 'decision',
    ];
}
