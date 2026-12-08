<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\InternshipProgram;
use App\Models\Payment;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_certificate_pdf_is_private_and_revocation_blocks_students(): void
    {
        $this->seed();
        $program = InternshipProgram::first();
        $batch = $program->batches()->first();
        $owner = $this->student('owner@example.com');
        $other = $this->student('other@example.com');
        $enrollment = Enrollment::create([
            'user_id' => $owner->id,
            'program_id' => $program->id,
            'batch_id' => $batch->id,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
        Storage::disk('public')->put('certificates/TIH-TEST-PRIV.pdf', '%PDF-1.7 private');
        $certificate = Certificate::create([
            'user_id' => $owner->id,
            'enrollment_id' => $enrollment->id,
            'program_id' => $program->id,
            'certificate_code' => 'TIH-TEST-PRIV',
            'issue_date' => now()->toDateString(),
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'file_path' => 'certificates/TIH-TEST-PRIV.pdf',
        ]);

        app(CertificateService::class)->relocatePublicFiles();

        $this->assertFalse(Storage::disk('public')->exists('certificates/TIH-TEST-PRIV.pdf'));
        $this->assertTrue(Storage::disk('local')->exists('certificates/TIH-TEST-PRIV.pdf'));
        $response = $this->get('/storage/certificates/TIH-TEST-PRIV.pdf');
        $this->assertNotSame(200, $response->status());
        $this->assertStringNotContainsString('%PDF', $response->getContent());

        $ownerToken = $owner->createToken('test')->plainTextToken;
        $this->withToken($ownerToken)->get('/api/student/certificates/'.$certificate->id.'/file')->assertOk();
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('test')->plainTextToken)
            ->get('/api/student/certificates/'.$certificate->id.'/file')
            ->assertForbidden()
            ->assertJsonMissingPath('exception');

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $admin = User::where('email', 'admin@techinclusive.com')->first();
        $adminToken = $admin->createToken('test')->plainTextToken;
        $this->withToken($adminToken)->get('/api/admin/certificates/'.$certificate->id.'/file')->assertOk();

        $certificate->update(['revoked_at' => now(), 'revoke_reason' => 'Test revoke']);
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($ownerToken)->get('/api/student/certificates/'.$certificate->id.'/file')->assertForbidden();
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->get('/api/admin/certificates/'.$certificate->id.'/file')->assertOk();

        $this->getJson('/api/certificates/TIH-TEST-PRIV')
            ->assertOk()
            ->assertJsonPath('data.revoked', true)
            ->assertJsonMissingPath('data.file_path');
    }

    public function test_demo_payment_cannot_activate_enrollment_outside_local_or_testing(): void
    {
        $this->seed();
        $student = $this->student('payer@example.com');
        $program = InternshipProgram::first();
        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'program_id' => $program->id,
            'batch_id' => $program->batches()->first()->id,
            'status' => 'pending_payment',
            'payment_status' => 'unpaid',
        ]);
        $payment = Payment::create([
            'user_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'program_id' => $program->id,
            'fee' => 2999,
            'discount' => 0,
            'amount' => 2999,
            'currency' => 'INR',
            'razorpay_order_id' => 'demo_should_not_pay',
            'status' => 'created',
        ]);

        $this->app['env'] = 'production';
        $this->withToken($student->createToken('test')->plainTextToken)
            ->postJson('/api/student/payments/demo', ['payment_id' => $payment->id])
            ->assertForbidden();

        $payment->refresh();
        $enrollment->refresh();
        $this->assertSame('created', $payment->status);
        $this->assertSame('unpaid', $enrollment->payment_status);
    }

    public function test_webhook_matches_amount_and_does_not_double_activate(): void
    {
        $this->seed();
        config(['services.razorpay.webhook_secret' => 'whsec_test']);
        $student = $this->student('webhook@example.com');
        $program = InternshipProgram::first();
        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'program_id' => $program->id,
            'batch_id' => $program->batches()->first()->id,
            'status' => 'pending_payment',
            'payment_status' => 'pending',
        ]);
        $payment = $this->payment($student, $enrollment, 'order_match_1', 100);
        $second = $this->payment($student, $enrollment, 'order_match_2', 100);

        $this->webhook('payment.captured', 'order_match_1', 'pay_bad', 50, 'INR')->assertStatus(422);
        $this->assertSame('created', $payment->fresh()->status);

        $this->webhook('payment.captured', 'order_match_1', 'pay_good', 10000, 'USD')->assertStatus(422);
        $this->webhook('payment.captured', 'order_match_1', 'pay_good', 10000, 'INR')->assertOk();
        $this->webhook('payment.captured', 'order_match_1', 'pay_good', 10000, 'INR')->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(1, Payment::where('enrollment_id', $enrollment->id)->where('status', 'paid')->count());
        $this->assertSame('active', $enrollment->fresh()->status);

        $this->webhook('payment.captured', 'order_match_2', 'pay_second', 10000, 'INR')->assertStatus(409);
        $this->assertSame('created', $second->fresh()->status);
        $this->assertSame(1, Payment::where('status', 'paid')->where('enrollment_id', $enrollment->id)->count());

        $this->webhook('payment.failed', 'order_match_1', 'pay_good', 10000, 'INR')->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);

        $this->webhook('payment.refunded', 'order_match_1', 'pay_good', 10000, 'INR')->assertOk();
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_enrollment_guard);
        $this->assertSame('refunded', $enrollment->fresh()->payment_status);
    }

    public function test_seeded_password_must_be_changed_before_the_dashboard(): void
    {
        $user = $this->student('locked@example.com');
        $user->forceFill(['must_change_password' => true])->save();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/student/dashboard')
            ->assertForbidden()
            ->assertJsonPath('code', 'password_change_required')
            ->assertJsonMissingPath('exception');

        $this->withToken($token)->postJson('/api/password/change', [
            'current_password' => 'OldPassword1',
            'password' => 'ChangeMe@2026',
            'password_confirmation' => 'ChangeMe@2026',
        ])->assertStatus(422);

        $this->withToken($token)->postJson('/api/password/change', [
            'current_password' => 'OldPassword1',
            'password' => 'BetterPassword1',
            'password_confirmation' => 'BetterPassword1',
        ])->assertOk()->assertJsonPath('user.must_change_password', false);

        $this->withToken($token)->getJson('/api/student/dashboard')->assertOk();
    }

    public function test_api_errors_do_not_include_exception_internals(): void
    {
        $this->getJson('/api/admin/dashboard')
            ->assertUnauthorized()
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace');
    }

    private function student(string $email): User
    {
        return User::create([
            'name' => 'Student',
            'email' => $email,
            'password' => 'OldPassword1',
            'role' => 'student',
        ]);
    }

    private function payment(User $student, Enrollment $enrollment, string $orderId, float $amount): Payment
    {
        return Payment::create([
            'user_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'program_id' => $enrollment->program_id,
            'fee' => $amount,
            'discount' => 0,
            'amount' => $amount,
            'currency' => 'INR',
            'razorpay_order_id' => $orderId,
            'status' => 'created',
        ]);
    }

    private function webhook(string $event, string $orderId, string $paymentId, int $amount, string $currency)
    {
        $body = json_encode([
            'event' => $event,
            'payload' => ['payment' => ['entity' => [
                'id' => $paymentId,
                'order_id' => $orderId,
                'amount' => $amount,
                'currency' => $currency,
            ]]],
        ]);

        return $this->call('POST', '/api/payments/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'whsec_test'),
        ], $body);
    }
}
