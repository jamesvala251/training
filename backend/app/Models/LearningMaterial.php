<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningMaterial extends Model
{
    protected $fillable = ['module_id', 'title', 'type', 'file_path', 'external_url', 'downloadable'];

    protected function casts(): array
    {
        return ['downloadable' => 'boolean'];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(WeeklyModule::class, 'module_id');
    }
}
