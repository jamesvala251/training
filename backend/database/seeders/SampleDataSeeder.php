<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ContactEnquiry;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\HubNotification;
use App\Models\InternshipProgram;
use App\Models\ModuleCompletion;
use App\Models\Payment;
use App\Models\ProjectSubmission;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WeeklyModule;
use App\Services\CertificateService;
use App\Support\SeedAccounts;
use Illuminate\Database\Seeder;
use RuntimeException;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') && SeedAccounts::isForbidden(env('SEED_PASSWORD'))) {
            throw new RuntimeException('Refusing to seed production sample accounts with a missing or known default SEED_PASSWORD.');
        }

        $password = env('SEED_PASSWORD', 'ChangeMe@2026');
        $admin = User::where('role', 'admin')->firstOrFail();
        $leadMentor = User::where('email', 'mentor@techinclusive.com')->firstOrFail();

        $mentorSeeds = [
            ['Riya Shah', 'mentor2@techinclusive.com', 'React mentor', 'React and UI'],
            ['Amit Desai', 'mentor3@techinclusive.com', 'Laravel mentor', 'PHP and APIs'],
            ['Neha Joshi', 'mentor4@techinclusive.com', 'Data mentor', 'Python and analytics'],
            ['Karan Mehta', 'mentor5@techinclusive.com', 'Mobile mentor', 'Flutter'],
        ];
        foreach ($mentorSeeds as [$name, $email, $designation, $expertise]) {
            $mentor = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role' => 'mentor',
                'email_verified_at' => now(),
            ]);
            $mentor->mentorProfile()->updateOrCreate(['user_id' => $mentor->id], [
                'designation' => $designation,
                'expertise' => $expertise,
                'bio' => 'Sample mentor account for the Internship Hub.',
            ]);
        }

        $students = [
            ['Asha Patel', 'asha.patel@student.test', '9876500001', 'MSU Vadodara', 'Vadodara', 'BTech', 'IT', '6'],
            ['Rohan Mehta', 'rohan.mehta@student.test', '9876500002', 'Nirma University', 'Ahmedabad', 'BE', 'Computer', '5'],
            ['Priya Shah', 'priya.shah@student.test', '9876500003', 'SVNIT', 'Surat', 'BTech', 'ICT', '7'],
            ['Jay Trivedi', 'jay.trivedi@student.test', '9876500004', 'Marwadi University', 'Rajkot', 'BCA', 'Computer Applications', '4'],
            ['Diya Parmar', 'diya.parmar@student.test', '9876500005', 'SPU', 'Anand', 'MCA', 'Computer Science', '2'],
        ];

        $programs = InternshipProgram::with('batches')->orderBy('id')->take(5)->get();

        foreach ($students as $index => [$name, $email, $mobile, $college, $city, $degree, $branch, $semester]) {
            $program = $programs[$index];
            $batch = $program->batches->first();
            $student = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role' => 'student',
                'mobile' => $mobile,
                'whatsapp' => $mobile,
                'email_verified_at' => now(),
                'mobile_verified_at' => now(),
                'consent_accepted_at' => now(),
            ]);
            $student->studentProfile()->updateOrCreate(['user_id' => $student->id], [
                'college_name' => $college,
                'city' => $city,
                'state' => 'Gujarat',
                'degree' => $degree,
                'branch' => $branch,
                'semester' => $semester,
                'graduation_year' => 2027,
                'preferred_program_id' => $program->id,
            ]);

            $enrollment = Enrollment::updateOrCreate(
                ['user_id' => $student->id, 'batch_id' => $batch->id],
                [
                    'program_id' => $program->id,
                    'status' => 'active',
                    'payment_status' => 'paid',
                    'progress_percent' => 100,
                    'start_date' => $batch->start_date,
                    'end_date' => $batch->end_date,
                    'recommended_at' => now(),
                    'recommendation_note' => 'Sample recommendation. Modules, assignment and project are complete.',
                ]
            );

            Payment::updateOrCreate(
                ['razorpay_order_id' => 'demo_seed_'.$enrollment->id],
                [
                    'user_id' => $student->id,
                    'enrollment_id' => $enrollment->id,
                    'program_id' => $program->id,
                    'fee' => $program->fee,
                    'discount' => 0,
                    'amount' => $program->fee,
                    'currency' => 'INR',
                    'razorpay_payment_id' => 'demo_pay_'.$enrollment->id,
                    'status' => 'paid',
                    'receipt_no' => 'TIH-R-SEED-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                ]
            );

            $modules = WeeklyModule::where('program_id', $program->id)->whereNull('batch_id')->get();
            foreach ($modules as $module) {
                ModuleCompletion::updateOrCreate(
                    ['user_id' => $student->id, 'module_id' => $module->id],
                    ['completed_at' => now()]
                );
            }

            $assignment = Assignment::where('batch_id', $batch->id)->first();
            $submission = AssignmentSubmission::updateOrCreate(
                ['assignment_id' => $assignment->id, 'user_id' => $student->id],
                [
                    'github_url' => 'https://github.com/techinclusive/sample-assignment-'.$index,
                    'description' => 'Sample week 1 checkpoint for '.$program->title.'.',
                    'status' => 'approved',
                    'marks' => 18,
                    'feedback' => 'Clear repository and a short write-up. Sample review.',
                    'allow_resubmit' => false,
                    'reviewed_by' => $leadMentor->id,
                    'reviewed_at' => now(),
                ]
            );
            Evaluation::updateOrCreate(
                ['subject_type' => AssignmentSubmission::class, 'subject_id' => $submission->id, 'mentor_id' => $leadMentor->id],
                [
                    'user_id' => $student->id,
                    'enrollment_id' => $enrollment->id,
                    'marks' => 18,
                    'comments' => 'Sample review. The checkpoint matches the brief.',
                    'decision' => 'approved',
                ]
            );

            $project = ProjectSubmission::updateOrCreate(
                ['enrollment_id' => $enrollment->id, 'user_id' => $student->id],
                [
                    'program_id' => $program->id,
                    'title' => $program->title.' sample project',
                    'description' => 'Sample final project so the project list has a reviewed row.',
                    'github_url' => 'https://github.com/techinclusive/sample-project-'.$index,
                    'demo_url' => 'https://example.com/demo-'.$index,
                    'status' => 'approved',
                    'marks' => 42,
                    'feedback' => 'Sample evaluation. The repository is complete enough to close the internship.',
                    'reviewed_by' => $leadMentor->id,
                    'reviewed_at' => now(),
                ]
            );
            Evaluation::updateOrCreate(
                ['subject_type' => ProjectSubmission::class, 'subject_id' => $project->id, 'mentor_id' => $leadMentor->id],
                [
                    'user_id' => $student->id,
                    'enrollment_id' => $enrollment->id,
                    'marks' => 42,
                    'comments' => 'Sample project review.',
                    'decision' => 'approved',
                ]
            );

            if (! Certificate::where('enrollment_id', $enrollment->id)->whereNull('revoked_at')->exists()) {
                app(CertificateService::class)->issue($enrollment->fresh(['program', 'user', 'batch']), $admin);
            }

            $notes = [
                ['registration', 'Welcome', 'Your sample student account is ready.'],
                ['payment', 'Payment confirmed', 'Sample receipt for '.$program->title.' is on the payment page.'],
                ['enrollment', 'Internship active', 'You are on '.$batch->name.'.'],
                ['assignment', 'Assignment reviewed', 'Your week 1 checkpoint was approved in this sample data.'],
                ['certificate', 'Certificate issued', 'Download it from Certificates. The QR code opens the public check page.'],
            ];
            foreach ($notes as [$type, $title, $body]) {
                HubNotification::updateOrCreate(
                    ['user_id' => $student->id, 'title' => $title],
                    ['type' => $type, 'body' => $body]
                );
            }
        }

        $coupons = [
            ['WELCOME10', 'percent', 10, null],
            ['FLAT500', 'flat', 500, null],
            ['WEB15', 'percent', 15, $programs[0]->id],
            ['REACT10', 'percent', 10, $programs[1]->id],
            ['DATA20', 'percent', 20, $programs[2]->id],
        ];
        foreach ($coupons as [$code, $type, $value, $programId]) {
            Coupon::updateOrCreate(['code' => $code], [
                'type' => $type,
                'value' => $value,
                'program_id' => $programId,
                'max_uses' => 50,
                'is_active' => true,
            ]);
        }

        $enquiries = [
            ['Asha Patel', 'asha.patel@student.test', '9876500001', 'Batch dates', 'Is the January batch fully online?'],
            ['Rahul Jain', 'rahul.jain@example.com', '9876500011', 'Fee question', 'Can a coupon be used with the Laravel track?'],
            ['Sneha Rao', 'sneha.rao@example.com', '9876500012', 'College letter', 'Do you provide a letter for the training cell?'],
            ['Meet Solanki', 'meet.solanki@example.com', '9876500013', 'Flutter seats', 'Are seats still open for Flutter in January?'],
            ['Krishna Iyer', 'krishna.iyer@example.com', '9876500014', 'Certificate check', 'How does someone else verify a certificate?'],
        ];
        foreach ($enquiries as [$name, $email, $phone, $subject, $message]) {
            ContactEnquiry::updateOrCreate(['email' => $email, 'subject' => $subject], [
                'name' => $name,
                'phone' => $phone,
                'message' => $message,
                'status' => 'open',
                'consent' => true,
            ]);
        }

        $stories = [
            ['Asha Patel', 'MSU Vadodara', 'Web Development', 'Sample story so this list is not empty. Not a published student quote.'],
            ['Rohan Mehta', 'Nirma University', 'React JS Development', 'Sample story so this list is not empty. Not a published student quote.'],
            ['Priya Shah', 'SVNIT', 'PHP Laravel Development', 'Sample story so this list is not empty. Not a published student quote.'],
            ['Jay Trivedi', 'Marwadi University', 'Python Development', 'Sample story so this list is not empty. Not a published student quote.'],
            ['Diya Parmar', 'SPU', 'Data Analytics', 'Sample story so this list is not empty. Not a published student quote.'],
        ];
        foreach ($stories as [$name, $role, $program, $content]) {
            Testimonial::updateOrCreate(['name' => $name, 'program' => $program], [
                'role' => $role,
                'content' => $content,
                'is_published' => false,
            ]);
        }
    }
}
