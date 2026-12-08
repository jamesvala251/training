<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactEnquiry extends Model
{
    protected $fillable = ['user_id', 'name', 'email', 'phone', 'subject', 'message', 'status', 'consent'];

    protected function casts(): array
    {
        return ['consent' => 'boolean'];
    }
}
