<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\InternshipProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternshipFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_and_student_payment_flow(): void
    {
        $this->seed();

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('stats.students', 0)
            ->assertJsonPath('stats.certificates', 0);

        $program = InternshipProgram::first();
        $this->getJson('/api/programs/'.$program->slug)
            ->assertOk()
            ->assertJsonPath('data.title', $program->title);

        $this->postJson('/api/contact', [
            'name' => 'Asha',
            'email' => 'asha@example.com',
            'phone' => '9999999999',
            'subject' => 'Question',
            'message' => 'Is the January batch online?',
        ])->assertStatus(422);

        $register = $this->postJson('/api/register', [
            'name' => 'Asha Patel',
            'email' => 'asha@example.com',
            'mobile' => '9999999999',
            'whatsapp' => '9999999999',
            'college_name' => 'MSU Vadodara',
            'city' => 'Vadodara',
            'state' => 'Gujarat',
            'degree' => 'BTech',
            'branch' => 'IT',
            'semester' => '6',
            'graduation_year' => 2027,
            'preferred_program_id' => $program->id,
            'password' => 'Student@2026',
            'password_confirmation' => 'Student@2026',
            'consent' => true,
        ])->assertCreated();

        $token = $register->json('token');
        $batchId = $program->batches()->first()->id;

        $enroll = $this->withToken($token)->postJson('/api/student/enrollments', [
            'program_id' => $program->id,
            'batch_id' => $batchId,
        ])->assertCreated();

        $order = $this->withToken($token)->postJson('/api/student/payments/order', [
            'enrollment_id' => $enroll->json('enrollment.id'),
        ])->assertOk();

        $this->assertStringStartsWith('demo_', $order->json('order_id'));

        $this->withToken($token)->postJson('/api/student/payments/demo', [
            'payment_id' => $order->json('payment_id'),
        ])->assertOk();

        $this->withToken($token)->getJson('/api/student/dashboard')
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid');

        $this->flushHeaders();
        $admin = User::where('email', 'admin@techinclusive.com')->first();
        $this->app['auth']->forgetGuards();

        $this->withToken($admin->createToken('test')->plainTextToken)
            ->postJson('/api/admin/certificates/issue', [
                'enrollment_id' => Enrollment::first()->id,
            ])
            ->assertStatus(422);

        $this->getJson('/api/certificates/DOES-NOT-EXIST')->assertNotFound();
    }

    public function test_student_cannot_open_admin_api(): void
    {
        $this->seed();
        $login = $this->postJson('/api/login', [
            'email' => 'mentor@techinclusive.com',
            'password' => 'ChangeMe@2026',
        ])->assertOk();

        $this->withToken($login->json('token'))->getJson('/api/admin/dashboard')->assertForbidden();
        $this->withToken($login->json('token'))->getJson('/api/mentor/dashboard')->assertOk();
    }
}
