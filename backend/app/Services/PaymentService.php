<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Support\Hub;
use Illuminate\Support\Facades\DB;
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
        $newlyPaid = false;
        $paid = DB::transaction(function () use ($payment, $paymentId, $signature, &$newlyPaid) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'paid') {
                return $locked;
            }

            $this->assertPayable($locked, $paymentId);

            $alreadyPaid = Payment::where('enrollment_id', $locked->enrollment_id)
                ->where('status', 'paid')
                ->where('id', '!=', $locked->id)
                ->lockForUpdate()
                ->exists();
            if ($alreadyPaid) {
                throw ValidationException::withMessages([
                    'payment' => 'This enrollment already has a successful payment.',
                ]);
            }

            $locked->forceFill([
                'status' => 'paid',
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature,
                'receipt_no' => $locked->receipt_no ?: $this->receiptNumber(),
                'paid_enrollment_guard' => $locked->enrollment_id,
            ])->save();

            if ($locked->coupon_id) {
                Coupon::where('id', $locked->coupon_id)->increment('used_count');
            }

            $enrollment = Enrollment::whereKey($locked->enrollment_id)->lockForUpdate()->first();
            if ($enrollment) {
                $enrollment->loadMissing('program', 'batch');
                $dates = $this->internshipDates($enrollment);
                $enrollment->forceFill([
                    'status' => 'active',
                    'payment_status' => 'paid',
                    'start_date' => $enrollment->start_date ?? $dates['start'],
                    'end_date' => $enrollment->end_date ?? $dates['end'],
                ])->save();
            }

            $newlyPaid = true;

            return $locked->fresh();
        });

        if ($newlyPaid) {
            $paid->loadMissing('user', 'program', 'enrollment');
            if ($paid->enrollment) {
                app(OfferLetterService::class)->issueIfAbsent($paid->enrollment->fresh());
            }
            Hub::notify(
                $paid->user,
                'payment',
                'Payment confirmed',
                'Your payment for '.$paid->program->title.' is confirmed. Receipt '.$paid->receipt_no.'. Your internship is now active.'
            );
            Hub::log($paid->user_id, 'payment.paid', $paid, [
                'amount' => $paid->amount,
                'order_id' => $paid->razorpay_order_id,
            ]);
        }

        return $paid;
    }

    public function webhookSignatureValid(string $body, string $secret, string $signature): bool
    {
        if ($secret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $body, $secret);

        return strlen($signature) === strlen($expected) && hash_equals($expected, $signature);
    }

    public function applyWebhook(array $payload): array
    {
        $event = (string) ($payload['event'] ?? '');
        $entity = $payload['payload']['payment']['entity'] ?? null;
        if (! is_array($entity)) {
            return ['status' => 200, 'body' => ['ok' => true]];
        }

        $orderId = (string) ($entity['order_id'] ?? '');
        if (str_starts_with($orderId, 'demo_')) {
            Hub::log(null, 'payment.webhook.rejected', null, ['reason' => 'demo_order', 'order_id' => $orderId]);

            return ['status' => 422, 'body' => ['message' => 'Demo orders cannot be confirmed by webhook.']];
        }

        $payment = Payment::where('razorpay_order_id', $orderId)->first();
        if (! $payment || $payment->razorpay_order_id !== $orderId) {
            Hub::log(null, 'payment.webhook.ignored', null, ['reason' => 'unknown_order', 'order_id' => $orderId, 'event' => $event]);

            return ['status' => 200, 'body' => ['ok' => true]];
        }

        if ($event === 'payment.captured') {
            $check = $this->capturedAmountMatches($payment, $entity);
            if ($check !== null) {
                Hub::log($payment->user_id, 'payment.webhook.rejected', $payment, $check + ['order_id' => $orderId]);

                return ['status' => 422, 'body' => ['message' => 'Captured payment does not match the order.']];
            }
            try {
                $this->markPaid($payment, $entity['id'] ?? null, null);
            } catch (ValidationException $e) {
                Hub::log($payment->user_id, 'payment.webhook.rejected', $payment, [
                    'reason' => 'duplicate_enrollment',
                    'order_id' => $orderId,
                ]);

                return ['status' => 409, 'body' => ['message' => 'This enrollment already has a successful payment.']];
            }

            return ['status' => 200, 'body' => ['ok' => true]];
        }

        if ($event === 'payment.failed') {
            $this->markFailed($payment, $entity['id'] ?? null);

            return ['status' => 200, 'body' => ['ok' => true]];
        }

        if (in_array($event, ['refund.processed', 'payment.refunded'], true)) {
            $this->markRefunded($payment);

            return ['status' => 200, 'body' => ['ok' => true]];
        }

        Hub::log($payment->user_id, 'payment.webhook.ignored', $payment, ['event' => $event, 'order_id' => $orderId]);

        return ['status' => 200, 'body' => ['ok' => true]];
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

    private function internshipDates(Enrollment $enrollment): array
    {
        if ($enrollment->batch) {
            return [
                'start' => $enrollment->batch->start_date->toDateString(),
                'end' => $enrollment->batch->end_date->toDateString(),
            ];
        }

        $days = max(1, (int) ($enrollment->program->duration_days ?: 90));
        $start = today();

        return [
            'start' => $start->toDateString(),
            'end' => $start->copy()->addDays($days - 1)->toDateString(),
        ];
    }

    private function assertPayable(Payment $payment, ?string $paymentId): void
    {
        $demoOrder = str_starts_with((string) $payment->razorpay_order_id, 'demo_');
        $demoPayment = str_starts_with((string) $paymentId, 'demo_');
        if (($demoOrder || $demoPayment) && ! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages(['payment' => 'Demo payments cannot activate an enrollment.']);
        }
    }

    private function capturedAmountMatches(Payment $payment, array $entity): ?array
    {
        $currency = strtoupper((string) ($entity['currency'] ?? ''));
        $amount = $entity['amount'] ?? null;
        $expected = (int) round(((float) $payment->amount) * 100);
        if ($currency !== 'INR' || ! is_numeric($amount) || (int) $amount !== $expected) {
            return [
                'reason' => 'amount_mismatch',
                'expected_paise' => $expected,
                'captured_paise' => is_numeric($amount) ? (int) $amount : null,
                'currency' => $currency,
            ];
        }

        return null;
    }

    private function markFailed(Payment $payment, ?string $paymentId): void
    {
        DB::transaction(function () use ($payment, $paymentId) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, ['paid', 'refunded'], true)) {
                Hub::log($locked->user_id, 'payment.webhook.ignored', $locked, ['reason' => 'failed_after_'.$locked->status]);

                return;
            }
            $locked->forceFill([
                'status' => 'failed',
                'razorpay_payment_id' => $paymentId ?: $locked->razorpay_payment_id,
            ])->save();
            $otherPaid = Payment::where('enrollment_id', $locked->enrollment_id)->where('status', 'paid')->exists();
            if (! $otherPaid) {
                Enrollment::whereKey($locked->enrollment_id)->update(['payment_status' => 'failed']);
            }
            Hub::log($locked->user_id, 'payment.failed', $locked, ['order_id' => $locked->razorpay_order_id]);
        });
    }

    private function markRefunded(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'refunded') {
                return;
            }
            $locked->forceFill([
                'status' => 'refunded',
                'paid_enrollment_guard' => null,
            ])->save();
            $otherPaid = Payment::where('enrollment_id', $locked->enrollment_id)->where('status', 'paid')->exists();
            if (! $otherPaid) {
                Enrollment::whereKey($locked->enrollment_id)->update([
                    'payment_status' => 'refunded',
                    'status' => 'rejected',
                ]);
            }
            Hub::log($locked->user_id, 'payment.refunded', $locked, ['order_id' => $locked->razorpay_order_id]);
        });
    }

    private function receiptNumber(): string
    {
        return 'TIH-R-'.now()->format('Y').'-'.str_pad((string) (Payment::whereNotNull('receipt_no')->count() + 1), 5, '0', STR_PAD_LEFT);
    }
}
