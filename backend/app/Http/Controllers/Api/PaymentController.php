<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\Hub;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function order(Request $request)
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'exists:enrollments,id'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ]);
        $enrollment = Enrollment::with('program', 'batch')->where('id', $data['enrollment_id'])->where('user_id', $request->user()->id)->firstOrFail();
        $payment = $this->payments->createOrder($enrollment, $data['coupon_code'] ?? null);
        $enrollment->update(['payment_status' => 'pending', 'status' => 'pending_payment']);

        return response()->json([
            'payment_id' => $payment->id,
            'order_id' => $payment->razorpay_order_id,
            'amount' => $payment->amount,
            'amount_paise' => (int) round($payment->amount * 100),
            'fee' => $payment->fee,
            'discount' => $payment->discount,
            'program' => $enrollment->program->title,
            'key' => config('services.razorpay.key'),
            'demo' => app()->environment(['local', 'testing'])
                && (str_starts_with($payment->razorpay_order_id, 'demo_') || (float) $payment->amount === 0.0),
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);
        $payment = Payment::where('razorpay_order_id', $data['razorpay_order_id'])->where('user_id', $request->user()->id)->firstOrFail();
        if (! $this->payments->verifySignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            $payment->update(['status' => 'failed']);
            $payment->enrollment->update(['payment_status' => 'failed']);
            Hub::log($request->user()->id, 'payment.failed', $payment);

            return response()->json(['message' => 'Payment signature could not be verified.'], 422);
        }
        $this->payments->markPaid($payment, $data['razorpay_payment_id'], $data['razorpay_signature']);

        return response()->json(['message' => 'Payment verified. Your internship is active.']);
    }

    public function demo(Request $request)
    {
        if (! app()->environment(['local', 'testing'])) {
            abort(403, 'Demo confirmation is only available before Razorpay keys are set.');
        }
        $data = $request->validate(['payment_id' => ['required', 'integer']]);
        $payment = Payment::where('id', $data['payment_id'])->where('user_id', $request->user()->id)->firstOrFail();
        if (! str_starts_with($payment->razorpay_order_id, 'demo_') && (float) $payment->amount !== 0.0) {
            abort(422, 'This order must be paid through Razorpay.');
        }
        if (config('services.razorpay.key') && (float) $payment->amount > 0) {
            abort(422, 'Razorpay is configured. Use the checkout instead of demo confirmation.');
        }
        $this->payments->markPaid($payment, 'demo_'.$payment->id, null);

        return response()->json(['message' => 'Payment recorded on the server. Your internship is active.']);
    }

    public function webhook(Request $request)
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        $body = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature');
        if (! $this->payments->webhookSignatureValid($body, $secret, $signature)) {
            Hub::log(null, 'payment.webhook.rejected', null, ['reason' => 'signature']);

            return response()->json(['message' => 'Invalid webhook signature.'], 400);
        }

        $result = $this->payments->applyWebhook($request->json()->all());

        return response()->json($result['body'], $result['status']);
    }
}
