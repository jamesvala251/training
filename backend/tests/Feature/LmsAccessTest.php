<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Enrollment;
use App\Models\InternshipProgram;
use App\Models\Lesson;
use App\Models\User;
use App\Models\WeeklyModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LmsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_enrolled_student_can_read_and_complete_a_lesson(): void
    {
        $this->seed();
        $program = InternshipProgram::first();
        $module = WeeklyModule::where('program_id', $program->id)->whereNull('batch_id')->first();
        $lesson = Lesson::create([
            'module_id' => $module->id,
            'position' => 1,
            'title' => 'How a request travels',
            'introduction' => 'A browser asks and a server answers.',
            'objectives' => ['Name a status code'],
            'body' => "## Explanation\n\nA **404** means the path was not found.\n\n```html\n<p>Hello</p>\n```",
            'summary' => 'Requests have status codes.',
            'checks' => [['question' => 'What is 404?', 'answer' => 'Not found']],
            'published' => true,
            'reading_minutes' => 6,
        ]);

        $student = $this->register('lms-student@example.com');
        $other = $this->register('lms-other@example.com');
        $enrollmentId = $this->pay($student['token'], $program->id);

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($other['token'])->getJson('/api/student/lessons/'.$lesson->id)->assertForbidden();

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($student['token'])
            ->getJson('/api/student/lessons/'.$lesson->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'How a request travels');

        $this->withToken($student['token'])
            ->postJson('/api/student/lessons/'.$lesson->id.'/progress', ['percent' => 40])
            ->assertOk();
        $this->withToken($student['token'])
            ->postJson('/api/student/lessons/'.$lesson->id.'/complete')
            ->assertOk();

        $this->withToken($student['token'])
            ->get('/api/student/lessons/'.$lesson->id.'/pdf')
            ->assertOk();

        $curriculum = $this->withToken($student['token'])
            ->getJson('/api/student/learning/'.$enrollmentId)
            ->assertOk();
        $this->assertSame(1, $curriculum->json('data.summary.lessons_completed'));

        $admin = User::where('email', 'admin@techinclusive.com')->first();
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $adminToken = $admin->createToken('test')->plainTextToken;
        $this->withToken($adminToken)
            ->putJson('/api/admin/lms/lessons/'.$lesson->id, [
                'title' => 'How a request travels',
                'introduction' => 'A browser asks and a server answers.',
                'objectives' => ['Name a status code'],
                'body' => "## Explanation\n\nStill a real note.",
                'summary' => 'Requests have status codes.',
                'published' => false,
            ])
            ->assertOk();

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->withToken($student['token'])->getJson('/api/student/lessons/'.$lesson->id)->assertNotFound();
    }

    public function test_monthly_assessment_records_an_attempt(): void
    {
        $this->seed();
        $program = InternshipProgram::first();
        $student = $this->register('quiz@example.com');
        $this->pay($student['token'], $program->id);
        $paper = Assessment::create([
            'program_id' => $program->id,
            'month_number' => 1,
            'title' => 'Month 1 check',
            'passing_percent' => 60,
            'published' => true,
        ]);
        $question = AssessmentQuestion::create([
            'assessment_id' => $paper->id,
            'position' => 1,
            'type' => 'mcq',
            'prompt' => 'Which status means not found?',
            'options' => ['200', '404'],
            'answer' => '404',
            'explanation' => '404 is not found.',
            'marks' => 1,
        ]);

        $this->withToken($student['token'])
            ->postJson('/api/student/assessments/'.$paper->id.'/attempts', [
                'answers' => [['question_id' => $question->id, 'value' => '404']],
            ])
            ->assertOk()
            ->assertJsonPath('data.passed', true);
    }

    private function pay(string $token, int $programId): int
    {
        $enroll = $this->withToken($token)->postJson('/api/student/enrollments', [
            'program_id' => $programId,
        ])->assertCreated();
        $order = $this->withToken($token)->postJson('/api/student/payments/order', [
            'enrollment_id' => $enroll->json('enrollment.id'),
        ])->assertOk();
        $this->withToken($token)->postJson('/api/student/payments/demo', [
            'payment_id' => $order->json('payment_id'),
        ])->assertOk();

        return (int) $enroll->json('enrollment.id');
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

        return ['token' => $response->json('token')];
    }
}
