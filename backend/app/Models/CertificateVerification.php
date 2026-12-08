<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateVerification extends Model
{
    public $timestamps = false;

    protected $fillable = ['certificate_id', 'ip', 'user_agent', 'created_at'];
}
