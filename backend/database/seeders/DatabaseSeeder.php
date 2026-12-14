<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\ProgramMonth;
use App\Models\Faq;
use App\Models\InternshipBatch;
use App\Models\InternshipProgram;
use App\Models\LearningMaterial;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\WeeklyModule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Support\SeedAccounts;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') && SeedAccounts::isForbidden(env('SEED_PASSWORD'))) {
            throw new RuntimeException('Refusing to seed production with a missing or known default SEED_PASSWORD.');
        }

        foreach ([
            ['admin', 'Administrator'],
            ['mentor', 'Mentor'],
            ['student', 'Student'],
        ] as [$name, $label]) {
            Role::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $password = env('SEED_PASSWORD', 'ChangeMe@2026');

        $admin = User::updateOrCreate(['email' => 'admin@techinclusive.com'], [
            'name' => 'Tech Inclusive Admin',
            'password' => $password,
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $mentor = User::updateOrCreate(['email' => 'mentor@techinclusive.com'], [
            'name' => 'Internship Mentor',
            'password' => $password,
            'role' => 'mentor',
            'email_verified_at' => now(),
        ]);
        $mentor->mentorProfile()->updateOrCreate(['user_id' => $mentor->id], [
            'designation' => 'Mentor',
            'expertise' => 'Web, Laravel, React and mobile delivery',
            'bio' => 'Reviews internship submissions for Tech Inclusive.',
        ]);

        $weeks = [
            [1, 1, 'Month 1 · Fundamentals', 'Introduction, learning materials, practical exercises and the first assignments.'],
            [2, 2, 'Month 2 · Practical implementation', 'Advanced concepts, hands-on exercises, technical assignments and a mini project.'],
            [3, 3, 'Month 3 · Final project', 'Project requirements, development, documentation and final submission.'],
        ];

        foreach ($this->catalog() as $item) {
            $program = InternshipProgram::updateOrCreate(['slug' => Str::slug($item['title'])], [
                ...$item,
                'skills' => $item['skills'],
                'outcomes' => $item['outcomes'],
                'is_active' => true,
            ]);

            foreach ($weeks as [$number, $month, $title, $description]) {
                ProgramMonth::updateOrCreate(
                    ['program_id' => $program->id, 'month_number' => $month],
                    ['title' => $title, 'summary' => $description]
                );
                $module = WeeklyModule::updateOrCreate(
                    ['program_id' => $program->id, 'batch_id' => null, 'week_number' => $number],
                    ['month_number' => $month, 'title' => $title, 'description' => $description.' '.$program->title.'.']
                );
                if ($number === 1) {
                    LearningMaterial::updateOrCreate(
                        ['module_id' => $module->id, 'title' => 'Week 1 notes'],
                        ['type' => 'notes', 'external_url' => null, 'downloadable' => false, 'file_path' => null]
                    );
                }
            }

            $batch = InternshipBatch::updateOrCreate(
                ['program_id' => $program->id, 'name' => $program->title.' · Jan 2027'],
                [
                    'mentor_id' => $mentor->id,
                    'start_date' => '2027-01-11',
                    'end_date' => '2027-02-05',
                    'enrollment_deadline' => '2027-01-08',
                    'max_students' => 30,
                    'status' => 'open',
                ]
            );

            Assignment::updateOrCreate(
                ['program_id' => $program->id, 'batch_id' => null, 'title' => 'Month 1 practical assignment'],
                [
                    'week_number' => 4,
                    'month_number' => 1,
                    'description' => 'Complete the fundamentals exercise for '.$program->title.' and describe what you built.',
                    'instructions' => 'Upload a PDF or ZIP, or paste a GitHub repository URL, and explain the work.',
                    'deadline' => now()->addDays(30)->toDateString(),
                    'total_marks' => 20,
                    'criteria' => 'The submission answers the brief and the write-up matches the files or repository.',
                ]
            );

            Assignment::updateOrCreate(
                ['batch_id' => $batch->id, 'title' => 'Week 1 checkpoint'],
                [
                    'program_id' => $program->id,
                    'week_number' => 1,
                    'month_number' => 1,
                    'description' => 'Show the setup for '.$program->title.' and a small exercise from the week 1 notes.',
                    'instructions' => 'Upload a PDF or ZIP, or paste the GitHub repository link, and describe what you built.',
                    'deadline' => '2027-01-17',
                    'total_marks' => 20,
                    'criteria' => 'Repository runs, the brief is answered, and the write-up matches the code.',
                ]
            );
        }

        $faqs = [
            ['How long is an internship?', 'Each program runs for three months (about 90 days) unless an admin changes that program’s duration. Your offer letter records the start and end dates that apply to you.'],
            ['When is the certificate issued?', 'After your payment is verified, you finish the required modules, your assignments and final project are approved, and the program duration is complete. Paying the fee issues an offer letter, not a completion certificate.'],
            ['Is the internship online?', 'Yes. Tech Inclusive is in Vadodara, and the internship itself is virtual. You submit work on GitHub and in the dashboard.'],
            ['Can I join more than one program?', 'Yes. Each application is a separate enrolment and a separate payment.'],
            ['What does the fee cover?', 'The published program fee covers the self-paced virtual internship, learning activities, project work and, if you complete the requirements, the completion certificate. The default fee is ₹2,999 until an admin changes it. It is not a job offer.'],
        ];
        foreach ($faqs as $index => [$question, $answer]) {
            Faq::updateOrCreate(['question' => $question], ['answer' => $answer, 'sort_order' => $index + 1, 'is_published' => true]);
        }

        foreach ([
            'email' => 'info@techinclusive.com',
            'phone' => '919974814949',
            'whatsapp' => '919974814949',
            'address' => '422, 4th Floor, B/H McDonald Complex, Orchid Plaza, Sama–Savli Road, Vadodara, Gujarat 390024',
            'hours' => 'Mon–Sat, 10:00 AM – 7:00 PM IST',
            'tagline' => 'Learn. Build. Get Certified.',
            'ga_measurement_id' => '',
            'meta_pixel_id' => '',
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        unset($admin);
    }

    private function catalog(): array
    {
        return [
            $this->program('Web Development', 'bi-window', 'Build a responsive business website with semantic HTML, CSS and a small amount of JavaScript.', ['HTML', 'CSS', 'Responsive layout', 'GitHub'], ['Publish a multi-page site', 'Explain your layout choices'], 'A responsive business website for a Vadodara service company, with a home page, services, and a contact section.', 'Basic computer use. No prior job experience required.'),
            $this->program('React JS Development', 'bi-filetype-jsx', 'Build a React admin interface with components, routing and data loaded from an API.', ['React', 'React Router', 'Components', 'API calls'], ['Structure a multi-screen UI', 'Keep state understandable'], 'An admin dashboard with a list, a detail view and a simple create form.', 'Comfortable with JavaScript and HTML.'),
            $this->program('PHP Laravel Development', 'bi-server', 'Build a Laravel REST API with validation, authentication and a MySQL schema.', ['PHP', 'Laravel', 'MySQL', 'REST'], ['Design a small API', 'Validate input and protect routes'], 'A REST API for an internship or catalogue resource, with auth and tests for the main endpoints.', 'PHP basics and an idea of how a database table works.'),
            $this->program('Python Development', 'bi-filetype-py', 'Write a Python application that reads data, cleans it and produces a result someone can check.', ['Python', 'Files', 'Functions', 'Testing a script'], ['Organise a script into functions', 'Handle messy input'], 'A data processing application that reads a CSV and writes a cleaned summary.', 'Any prior programming class is enough.'),
            $this->program('Artificial Intelligence & Machine Learning', 'bi-cpu', 'Train a small prediction model and explain what it can and cannot claim.', ['Python', 'Pandas', 'A simple model', 'Evaluation'], ['Prepare a dataset', 'Report accuracy without overclaiming'], 'A basic prediction model on a public or college-approved dataset, with a short error analysis.', 'Python basics. Statistics is helpful, not mandatory.'),
            $this->program('Data Analytics', 'bi-bar-chart', 'Turn a business spreadsheet into a dashboard a manager can read.', ['Spreadsheets', 'Charts', 'Metrics', 'A BI tool or Python'], ['Define a metric', 'Present a finding with the number beside it'], 'A business intelligence dashboard for sales or operations, with three questions answered.', 'Comfort with spreadsheets.'),
            $this->program('Flutter Mobile App Development', 'bi-phone', 'Build a small Flutter app with navigation and one persisted feature.', ['Dart', 'Flutter', 'Widgets', 'Navigation'], ['Ship a two-screen flow', 'Store a little data on device'], 'A mobile application for a local service, such as a booking or catalogue flow.', 'Any programming course. Android Studio or VS Code installed.'),
            $this->program('UI/UX Design', 'bi-palette', 'Design a mobile or web flow and explain the decisions in a short case study.', ['User flows', 'Wireframes', 'Visual hierarchy', 'Figma'], ['Document a user task', 'Hand off a screen that a developer can build'], 'A UI case study for one internship or college service, from flow to high-fidelity screens.', 'Interest in design. Figma account.'),
            $this->program('Cyber Security', 'bi-shield-lock', 'Practise defensive review: find common web risks and write how you would fix them.', ['OWASP basics', 'Passwords', 'HTTPS', 'Safe reporting'], ['Recognise a few common flaws', 'Write a fix, not an exploit'], 'A security review of a small demo application you are allowed to test, with fixes described.', 'Web basics. You only test systems you have permission to test.'),
            $this->program('Java Development', 'bi-cup-hot', 'Build a small Java application with a clear model and a way to store records.', ['Java', 'OOP', 'Collections', 'Persistence'], ['Model a domain', 'Separate input from storage'], 'A Java application that manages records for a small business process.', 'An introduction to Java or another object-oriented language.'),
        ];
    }

    private function program(string $title, string $icon, string $summary, array $skills, array $outcomes, string $project, string $prerequisites): array
    {
        return [
            'title' => $title,
            'summary' => $summary,
            'description' => $summary.' The three months move from fundamentals, to practical implementation, to a final project. Work is submitted in the Internship Hub and, where it is code, on GitHub.',
            'duration_weeks' => 12,
            'duration_days' => 90,
            'delivery_mode' => 'Virtual / Online',
            'skills' => $skills,
            'outcomes' => $outcomes,
            'project_details' => $project,
            'prerequisites' => $prerequisites,
            'fee' => 2999,
            'icon' => $icon,
        ];
    }
}
