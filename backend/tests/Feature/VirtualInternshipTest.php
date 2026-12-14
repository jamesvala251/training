<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\InternshipProgram;
use App\Models\ModuleCompletion;
use App\Models\OfferLetter;
use App\Models\ProjectSubmission;
use App\Models\User;
use App\Models\WeeklyModule;
use App\Services\CertificateService;
use App\Support\Hub;
use chillerlan\QRCode\QRCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VirtualInternshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_paced_payment_creates_one_offer_letter_and_blocks_early_certificate(): void
    {
        $this->seed();
        $program = InternshipProgram::first();
        $this->assertSame(90, (int) $program->duration_days);

        $student = $this->register('asha@example.com');
        $other = $this->register('other@example.com');

        $enroll = $this->withToken($student['token'])->postJson('/api/student/enrollments', [
            'program_id' => $program->id,
        ])->assertCreated();

        $order = $this->withToken($student['token'])->postJson('/api/student/payments/order', [
            'enrollment_id' => $enroll->json('enrollment.id'),
        ])->assertOk();
        $this->assertStringStartsWith('demo_', $order->json('order_id'));

        $this->withToken($student['token'])->postJson('/api/student/payments/demo', [
            'payment_id' => $order->json('payment_id'),
        ])->assertOk();

        $enrollment = Enrollment::findOrFail($enroll->json('enrollment.id'));
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertNotNull($enrollment->start_date);
        $this->assertTrue($enrollment->end_date->greaterThan($enrollment->start_date));
        $this->assertSame(1, OfferLetter::where('enrollment_id', $enrollment->id)->whereNull('superseded_at')->count());

        $letter = OfferLetter::where('enrollment_id', $enrollment->id)->first();
        $this->withToken($student['token'])
            ->get('/api/student/offer-letters/'.$letter->id.'/file')
            ->assertOk();

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($other['token'])
            ->getJson('/api/student/offer-letters/'.$letter->id.'/file')
            ->assertForbidden();

        $admin = User::where('email', 'admin@techinclusive.com')->first();
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $adminToken = $admin->createToken('test')->plainTextToken;
        $this->withToken($adminToken)
            ->postJson('/api/admin/certificates/issue', ['enrollment_id' => $enrollment->id])
            ->assertStatus(422);

        $this->withToken($adminToken)
            ->postJson('/api/admin/offer-letters/'.$letter->id.'/reissue', ['reason' => 'Corrected the student name spelling'])
            ->assertOk();
        $this->assertSame(2, OfferLetter::where('enrollment_id', $enrollment->id)->count());
        $this->assertSame(1, OfferLetter::where('enrollment_id', $enrollment->id)->whereNull('superseded_at')->count());
    }

    public function test_certificate_requires_work_duration_and_admin_approval(): void
    {
        Storage::fake('local');
        $this->seed();
        $program = InternshipProgram::first();
        $student = $this->register('finish@example.com');
        $enroll = $this->withToken($student['token'])->postJson('/api/student/enrollments', [
            'program_id' => $program->id,
        ])->assertCreated();
        $enrollmentId = $enroll->json('enrollment.id');
        $order = $this->withToken($student['token'])->postJson('/api/student/payments/order', [
            'enrollment_id' => $enrollmentId,
        ])->assertOk();
        $this->withToken($student['token'])->postJson('/api/student/payments/demo', [
            'payment_id' => $order->json('payment_id'),
        ])->assertOk();

        $enrollment = Enrollment::findOrFail($enrollmentId);
        foreach (WeeklyModule::where('program_id', $program->id)->whereNull('batch_id')->pluck('id') as $moduleId) {
            ModuleCompletion::create([
                'user_id' => $student['user']->id,
                'module_id' => $moduleId,
                'completed_at' => now(),
            ]);
        }
        $assignment = Assignment::where('program_id', $program->id)->whereNull('batch_id')->first();
        if ($assignment) {
            AssignmentSubmission::create([
                'assignment_id' => $assignment->id,
                'user_id' => $student['user']->id,
                'description' => 'Finished the practical.',
                'status' => 'approved',
            ]);
        }
        ProjectSubmission::create([
            'enrollment_id' => $enrollment->id,
            'user_id' => $student['user']->id,
            'program_id' => $program->id,
            'title' => 'Final build',
            'description' => 'A small application.',
            'github_url' => 'https://github.com/example/final',
            'technology_stack' => 'Laravel, React',
            'status' => 'approved',
        ]);

        $admin = User::where('email', 'admin@techinclusive.com')->first();
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $adminToken = $admin->createToken('test')->plainTextToken;

        $this->withToken($adminToken)
            ->postJson('/api/admin/enrollments/'.$enrollment->id.'/approve-completion', [])
            ->assertStatus(422);

        $enrollment->forceFill([
            'end_date' => now()->subDay()->toDateString(),
            'status' => 'active',
        ])->save();

        $this->withToken($adminToken)
            ->postJson('/api/admin/enrollments/'.$enrollment->id.'/approve-completion', ['note' => 'Work checked'])
            ->assertOk();
        $this->withToken($adminToken)
            ->postJson('/api/admin/certificates/issue', ['enrollment_id' => $enrollment->id])
            ->assertOk();

        $certificate = Certificate::where('enrollment_id', $enrollment->id)->whereNull('revoked_at')->first();
        $this->assertNotNull($certificate);
        $this->assertMatchesRegularExpression('/^TIH-\d{4}-\d{6}$/', $certificate->certificate_code);
        $this->assertSame(64, strlen((string) $certificate->verification_token));
        $url = Hub::certificateVerifyUrl($certificate->verification_token);
        $this->assertStringStartsWith('https://training.techinclusive.com/verify/', $url);
        $qr = app(CertificateService::class)->verificationQr($url);
        $binary = base64_decode((string) preg_replace('#^data:image/\w+;base64,#', '', $qr));
        $this->assertSame($url, (string) (new QRCode)->readFromBlob($binary));
        Storage::disk('local')->assertExists($certificate->file_path);
        $this->getJson('/api/certificates/'.$certificate->certificate_code)
            ->assertOk()
            ->assertJsonPath('data.student_name', 'Asha Patel')
            ->assertJsonPath('data.revoked', false)
            ->assertJsonPath('data.signatory', 'J.M. Vala, Director')
            ->assertJsonMissingPath('data.file_path');
        $this->getJson('/api/certificates/verify/'.$certificate->verification_token)
            ->assertOk()
            ->assertJsonPath('data.certificate_id', $certificate->certificate_code)
            ->assertJsonPath('data.revoked', false);
        $this->getJson('/api/certificates/verify/not-a-real-token')
            ->assertNotFound()
            ->assertJsonPath('message', 'Certificate not found.');

        $other = $this->register('other-cert@example.com');
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($other['token'])
            ->get('/api/student/certificates/'.$certificate->id.'/file')
            ->assertForbidden();
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->withToken($adminToken)
            ->postJson('/api/admin/certificates/'.$certificate->id.'/revoke', ['reason' => 'Issued against the wrong enrollment'])
            ->assertOk();
        $this->getJson('/api/certificates/'.$certificate->certificate_code)
            ->assertOk()
            ->assertJsonPath('data.revoked', true);
        $this->getJson('/api/certificates/verify/'.$certificate->verification_token)
            ->assertOk()
            ->assertJsonPath('data.revoked', true)
            ->assertJsonPath('data.completion_status', 'Revoked');

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($student['token'])
            ->get('/api/student/certificates/'.$certificate->id.'/file')
            ->assertForbidden();
    }

    private function register(string $email): array
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Asha Patel',
            'email' => $email,
            'mobile' => '9999999999',
            'whatsapp' => '9999999999',
            'college_name' => 'MSU Vadodara',
            'city' => 'Vadodara',
            'state' => 'Gujarat',
            'degree' => 'BTech',
            'branch' => 'IT',
            'semester' => '6',
            'graduation_year' => 2027,
            'preferred_program_id' => InternshipProgram::first()->id,
            'password' => 'Student@2026',
            'password_confirmation' => 'Student@2026',
            'consent' => true,
        ])->assertCreated();

        return [
            'token' => $response->json('token'),
            'user' => User::where('email', $email)->first(),
        ];
    }
}
