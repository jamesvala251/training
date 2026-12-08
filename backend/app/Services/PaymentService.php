<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Support\Hub;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Razorpay\Api\Api;

class PaymentService
{
    public function quote(Enrollment $enrollment, ?string $code): array
    {
        $program = $enrollment->program;
        $fee = (float) $program->fee;
        $discount = 0.0;
        $coupon = null;

        if ($code) {
            $coupon = Coupon::where('code', strtoupper(trim($code)))->where('is_active', true)->first();
            if (! $coupon) {
                throw ValidationException::withMessages(['coupon_code' => 'That coupon is not active.']);
            }
            if ($coupon->expires_at && $coupon->expires_at->isPast()) {
                throw ValidationException::withMessages(['coupon_code' => 'That coupon has expired.']);
            }
            if ($coupon->max_uses && $coupon->used_count >= $coupon->max_uses) {
                throw ValidationException::withMessages(['coupon_code' => 'That coupon has been fully used.']);
            }
            if ($coupon->program_id && (int) $coupon->program_id !== (int) $program->id) {
                throw ValidationException::withMessages(['coupon_code' => 'That coupon does not apply to this program.']);
            }
            $discount = $coupon->type === 'percent'
                ? round($fee * ($coupon->value / 100), 2)
                : min($fee, (float) $coupon->value);
        }

        return [
            'fee' => $fee,
            'discount' => $discount,
            'amount' => round(max(0, $fee - $discount), 2),
            'coupon' => $coupon,
        ];
    }

    public function createOrder(Enrollment $enrollment, ?string $code): Payment
    {
        if ($enrollment->payment_status === 'paid') {
            throw ValidationException::withMessages(['enrollment' => 'This internship is already paid.']);
        }

        $quote = $this->quote($enrollment, $code);
        $existing = Payment::where('enrollment_id', $enrollment->id)->where('status', 'created')->latest()->first();
        if ($existing && (float) $existing->amount === (float) $quote['amount']) {
            return $existing;
        }

        $orderId = $this->razorpayOrderId($quote['amount'], 'enr-'.$enrollment->id);

        return Payment::create([
            'user_id' => $enrollment->user_id,
            'enrollment_id' => $enrollment->id,
            'program_id' => $enrollment->program_id,
            'coupon_id' => $quote['coupon']?->id,
            'fee' => $quote['fee'],
            'discount' => $quote['discount'],
            'amount' => $quote['amount'],
            'currency' => 'INR',
            'razorpay_order_id' => $orderId,
            'status' => 'created',
        ]);
    }

    public function markPaid(Payment $payment, ?string $paymentId, ?string $signature): Payment
    {
        if ($payment->status === 'paid') {
            return $payment;
        }

        $payment->forceFill([
            'status' => 'paid',
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
            'receipt_no' => $payment->receipt_no ?: $this->receiptNumber(),
        ])->save();

        if ($payment->coupon_id) {
            Coupon::where('id', $payment->coupon_id)->increment('used_count');
        }

        $enrollment = $payment->enrollment;
        $batch = $enrollment->batch;
        $enrollment->forceFill([
            'status' => 'active',
            'payment_status' => 'paid',
            'start_date' => $batch?->start_date,
            'end_date' => $batch?->end_date,
        ])->save();

        Hub::notify(
            $payment->user,
            'payment',
            'Payment confirmed',
            'Your payment for '.$payment->program->title.' is confirmed. Receipt '.$payment->receipt_no.'. Your internship is now active.'
        );
        Hub::log($payment->user_id, 'payment.paid', $payment, ['amount' => $payment->amount]);

        return $payment;
    }

    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.secret');
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $secret);

        return $secret !== '' && hash_equals($expected, $signature);
    }

    private function razorpayOrderId(float $amount, string $receipt): string
    {
        $key = config('services.razorpay.key');
        $secret = config('services.razorpay.secret');

        if ($key && $secret && $amount > 0) {
            $api = new Api($key, $secret);
            $order = $api->order->create([
                'amount' => (int) round($amount * 100),
                'currency' => 'INR',
                'receipt' => $receipt,
                'payment_capture' => 1,
            ]);

            return $order['id'];
        }

        if (! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages(['payment' => 'Razorpay is not configured.']);
        }

        return 'demo_'.Str::uuid();
    }

    private function receiptNumber(): string
    {
        return 'TIH-R-'.now()->format('Y').'-'.str_pad((string) (Payment::whereNotNull('receipt_no')->count() + 1), 5, '0', STR_PAD_LEFT);
    }
}
