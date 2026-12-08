<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'user_id', 'enrollment_id', 'program_id', 'coupon_id', 'fee', 'discount', 'amount',
        'currency', 'razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature',
        'status', 'receipt_no',
    ];

    protected function casts(): array
    {
        return [
            'fee' => 'float',
            'discount' => 'float',
            'amount' => 'float',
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

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
