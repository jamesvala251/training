<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ContactEnquiry;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\InternshipBatch;
use App\Models\InternshipProgram;
use App\Models\LearningMaterial;
use App\Models\Payment;
use App\Models\ProjectSubmission;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WeeklyModule;
use App\Services\CertificateService;
use App\Services\ProgressService;
use App\Support\Hub;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function __construct(private CertificateService $certificates, private ProgressService $progress) {}

    public function dashboard()
    {
        return response()->json(['data' => [
            'students' => User::where('role', 'student')->count(),
            'active_students' => Enrollment::where('status', 'active')->distinct('user_id')->count('user_id'),
            'enrollments' => Enrollment::count(),
            'revenue' => (float) Payment::where('status', 'paid')->sum('amount'),
            'pending_payments' => Payment::where('status', 'created')->count(),
            'programs' => InternshipProgram::where('is_active', true)->count(),
            'batches' => InternshipBatch::whereIn('status', ['open', 'running'])->count(),
            'certificates' => Certificate::whereNull('revoked_at')->count(),
            'awaiting_review' => AssignmentSubmission::where('status', 'submitted')->count() + ProjectSubmission::where('status', 'submitted')->count(),
        ]]);
    }

    public function students()
    {
        $rows = User::with('studentProfile.preferredProgram')->where('role', 'student')->latest()->get();

        return response()->json(['data' => $rows->map(fn ($user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'college_name' => $user->studentProfile->college_name ?? '',
            'city' => $user->studentProfile->city ?? '',
            'preferred_program' => $user->studentProfile->preferredProgram->title ?? '',
        ])]);
    }

    public function exportStudents()
    {
        $rows = User::with('studentProfile')->where('role', 'student')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Mobile', 'WhatsApp', 'College', 'City', 'State', 'Degree', 'Branch', 'Semester', 'Graduation year']);
            foreach ($rows as $user) {
                $profile = $user->studentProfile;
                fputcsv($out, [
                    $user->name, $user->email, $user->mobile, $user->whatsapp,
                    $profile->college_name ?? '', $profile->city ?? '', $profile->state ?? '',
                    $profile->degree ?? '', $profile->branch ?? '', $profile->semester ?? '', $profile->graduation_year ?? '',
                ]);
            }
            fclose($out);
        }, 'tech-inclusive-students.csv', ['Content-Type' => 'text/csv']);
    }

    public function deleteStudent(User $user)
    {
        if ($user->role !== 'student') {
            abort(404);
        }
        if ($user->enrollments()->exists()) {
            return response()->json(['message' => 'This student has enrolments, so the record stays.'], 422);
        }
        $user->delete();

        return response()->json(['message' => 'Student removed.']);
    }

    public function programs()
    {
        return response()->json(['data' => InternshipProgram::orderBy('title')->get()]);
    }

    public function storeProgram(Request $request)
    {
        $data = $this->programData($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $program = InternshipProgram::create($data);
        $this->seedModules($program);
        Hub::log($request->user()->id, 'program.created', $program);

        return response()->json(['data' => $program], 201);
    }

    public function updateProgram(Request $request, InternshipProgram $program)
    {
        $data = $this->programData($request, $program->id);
        if ($program->title !== $data['title']) {
            $data['slug'] = $this->uniqueSlug($data['title'], $program->id);
        }
        $program->update($data);
        Hub::log($request->user()->id, 'program.updated', $program);

        return response()->json(['data' => $program]);
    }

    public function batches()
    {
        $rows = InternshipBatch::with('program', 'mentor')->withCount('enrollments')->latest()->get();

        return response()->json([
            'data' => $rows->map(fn ($batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'program' => $batch->program->title,
                'mentor' => $batch->mentor?->name ?? 'Not assigned',
                'start_date' => $batch->start_date->toDateString(),
                'end_date' => $batch->end_date->toDateString(),
                'max_students' => $batch->max_students,
                'enrolled' => $batch->enrollments_count,
                'status' => $batch->status,
            ]),
            'programs' => InternshipProgram::orderBy('title')->get(['id', 'title']),
            'mentors' => User::where('role', 'mentor')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeBatch(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'program_id' => ['required', 'exists:internship_programs,id'],
            'mentor_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'mentor')],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'enrollment_deadline' => ['required', 'date', 'before_or_equal:start_date'],
            'max_students' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['nullable', 'in:open,closed,running,completed'],
        ]);
        $batch = InternshipBatch::create([...$data, 'status' => $data['status'] ?? 'open']);
        Hub::log($request->user()->id, 'batch.created', $batch);

        return response()->json(['data' => $batch], 201);
    }

    public function mentors()
    {
        $rows = User::with('mentorProfile')->where('role', 'mentor')->orderBy('name')->get();

        return response()->json(['data' => $rows->map(fn ($user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'expertise' => $user->mentorProfile->expertise ?? '',
            'designation' => $user->mentorProfile->designation ?? '',
        ])]);
    }

    public function storeMentor(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'designation' => ['nullable', 'string', 'max:120'],
            'expertise' => ['nullable', 'string', 'max:190'],
            'bio' => ['nullable', 'string'],
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'mentor',
            'email_verified_at' => now(),
        ]);
        $user->mentorProfile()->create(collect($data)->only(['designation', 'expertise', 'bio'])->all());
        Hub::notify($user, 'account', 'Mentor account', 'A Tech Inclusive mentor login was created for this email. Change the temporary password after you sign in.');

        return response()->json(['message' => 'Mentor added.'], 201);
    }

    public function materials()
    {
        $rows = LearningMaterial::with('module')->latest()->get();
        $modules = WeeklyModule::with('program')->orderBy('program_id')->orderBy('week_number')->get()->map(fn ($module) => [
            'id' => $module->id,
            'label' => $module->program->title.' · Week '.$module->week_number.' · '.$module->title,
        ]);

        return response()->json([
            'data' => $rows->map(fn ($row) => ['id' => $row->id, 'title' => $row->title, 'type' => $row->type]),
            'modules' => $modules,
        ]);
    }

    public function storeMaterial(Request $request)
    {
        $data = $request->validate([
            'module_id' => ['required', 'exists:weekly_modules,id'],
            'title' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:pdf,video,tutorial,code,notes,reference'],
            'external_url' => ['nullable', 'url'],
            'file' => ['nullable', 'file', 'mimes:pdf,zip,txt,png,jpg,jpeg', 'max:15360'],
        ]);
        LearningMaterial::create([
            'module_id' => $data['module_id'],
            'title' => $data['title'],
            'type' => $data['type'],
            'external_url' => $data['external_url'] ?? null,
            'file_path' => $request->file('file')?->store('materials', 'public'),
            'downloadable' => true,
        ]);

        return response()->json(['message' => 'Material added.'], 201);
    }

    public function deleteMaterial(LearningMaterial $material)
    {
        $material->delete();

        return response()->json(['message' => 'Material removed.']);
    }

    public function assignments()
    {
        $rows = Assignment::with('batch')->latest()->get();

        return response()->json([
            'data' => $rows->map(fn ($row) => [
                'id' => $row->id,
                'title' => $row->title,
                'batch' => $row->batch?->name ?? 'Self-paced',
                'week_number' => $row->week_number,
                'deadline' => $row->deadline->toDateString(),
            ]),
            'batches' => InternshipBatch::orderBy('name')->get(['id', 'name']),
            'programs' => InternshipProgram::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function storeAssignment(Request $request)
    {
        $request->merge([
            'batch_id' => $request->input('batch_id') ?: null,
            'program_id' => $request->input('program_id') ?: null,
        ]);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'program_id' => ['nullable', 'exists:internship_programs,id'],
            'batch_id' => ['nullable', 'exists:internship_batches,id'],
            'week_number' => ['required', 'integer', 'min:1', 'max:16'],
            'month_number' => ['nullable', 'integer', 'min:1', 'max:12'],
            'description' => ['required', 'string'],
            'instructions' => ['required', 'string'],
            'deadline' => ['required', 'date'],
            'total_marks' => ['required', 'integer', 'min:1', 'max:100'],
            'criteria' => ['required', 'string'],
        ]);
        $batch = $data['batch_id'] ? InternshipBatch::findOrFail($data['batch_id']) : null;
        $programId = $batch?->program_id ?? $data['program_id'] ?? null;
        if (! $programId) {
            return response()->json(['message' => 'Choose a program or a batch.'], 422);
        }
        $assignment = Assignment::create([
            ...$data,
            'program_id' => $programId,
            'batch_id' => $batch?->id,
            'month_number' => $data['month_number'] ?? null,
        ]);
        $listeners = $batch
            ? $batch->enrollments()->where('payment_status', 'paid')->with('user')->get()
            : Enrollment::where('program_id', $programId)->whereNull('batch_id')->where('payment_status', 'paid')->with('user')->get();
        foreach ($listeners as $enrollment) {
            Hub::notify($enrollment->user, 'assignment', 'New assignment', $assignment->title.' is due '.$assignment->deadline->toDateString().'.');
        }

        return response()->json(['message' => 'Assignment created.'], 201);
    }

    public function projects()
    {
        $rows = ProjectSubmission::with('student', 'program')->latest()->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'title' => $row->title,
            'student' => $row->student->name,
            'program' => $row->program->title,
            'github_url' => $row->github_url,
            'status' => $row->status,
            'marks' => $row->marks,
            'enrollment_id' => $row->enrollment_id,
        ])]);
    }

    public function payments()
    {
        $rows = Payment::with('user', 'program')->latest()->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'student' => $row->user->name,
            'program' => $row->program->title,
            'amount' => $row->amount,
            'status' => $row->status,
            'razorpay_order_id' => $row->razorpay_order_id,
            'razorpay_payment_id' => $row->razorpay_payment_id,
        ])]);
    }

    public function coupons()
    {
        return response()->json([
            'data' => Coupon::latest()->get(),
            'programs' => InternshipProgram::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function storeCoupon(Request $request)
    {
        $request->merge(['program_id' => $request->input('program_id') ?: null]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'type' => ['required', 'in:percent,flat'],
            'value' => ['required', 'numeric', 'min:1'],
            'program_id' => ['nullable', 'exists:internship_programs,id'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
        ]);
        if ($data['type'] === 'percent' && $data['value'] > 100) {
            return response()->json(['message' => 'A percent coupon cannot exceed 100.'], 422);
        }
        Coupon::create([
            ...$data,
            'code' => strtoupper($data['code']),
            'program_id' => $data['program_id'] ?: null,
            'is_active' => true,
        ]);

        return response()->json(['message' => 'Coupon saved.'], 201);
    }

    public function certificateIndex(Request $request)
    {
        $query = Certificate::with('user', 'program', 'reissuedFrom')->withCount('verifications')->latest('issue_date');
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('certificate_code', 'like', $term)
                    ->orWhereHas('user', fn ($users) => $users->where('name', 'like', $term));
            });
        }
        if ($request->filled('program_id')) {
            $query->where('program_id', $request->integer('program_id'));
        }
        if ($request->filled('from')) {
            $query->whereDate('issue_date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('issue_date', '<=', $request->date('to'));
        }

        $rows = $query->get();

        return response()->json([
            'data' => $rows->map(fn ($row) => [
                'id' => $row->id,
                'certificate_id' => $row->certificate_code,
                'student' => $row->user->name,
                'program' => $row->program->title,
                'program_id' => $row->program_id,
                'issue_date' => $row->issue_date->toDateString(),
                'start_date' => $row->start_date->toDateString(),
                'end_date' => $row->end_date->toDateString(),
                'revoked' => (bool) $row->revoked_at,
                'revoke_reason' => $row->revoke_reason,
                'revoked_at' => optional($row->revoked_at)?->toDateString(),
                'reissue_reason' => $row->reissue_reason,
                'reissued_from' => $row->reissuedFrom?->certificate_code,
                'verify_url' => $row->verification_token ? \App\Support\Hub::certificateVerifyUrl($row->verification_token) : null,
                'verifications' => $row->verifications_count,
            ]),
            'programs' => InternshipProgram::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function eligible()
    {
        $rows = Enrollment::with('user', 'program')->where('payment_status', 'paid')->get()->map(function ($enrollment) {
            $check = $this->progress->eligibility($enrollment);
            $ready = collect($check['checks'])->except(['completion_approved', 'not_issued'])->every(fn ($ok) => $ok === true);

            return $ready && $check['checks']['not_issued'] ? [
                'enrollment_id' => $enrollment->id,
                'student' => $enrollment->user->name,
                'program' => $enrollment->program->title,
                'completion_approved' => $check['checks']['completion_approved'],
                'checks' => $check['checks'],
            ] : null;
        })->filter()->values();

        return response()->json(['data' => $rows]);
    }

    public function issueCertificate(Request $request)
    {
        $data = $request->validate(['enrollment_id' => ['required', 'exists:enrollments,id']]);
        $enrollment = Enrollment::with('program', 'user', 'batch')->findOrFail($data['enrollment_id']);
        $certificate = $this->certificates->issue($enrollment, $request->user());

        return response()->json(['message' => 'Certificate '.$certificate->certificate_code.' issued.', 'data' => $certificate]);
    }

    public function certificateFile(Certificate $certificate)
    {
        return $this->certificates->download($certificate);
    }

    public function revokeCertificate(Request $request, Certificate $certificate)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->certificates->revoke($certificate, $request->user(), $data['reason']);

        return response()->json(['message' => 'Certificate revoked.']);
    }

    public function testimonials()
    {
        return response()->json(['data' => Testimonial::latest()->get()]);
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'string', 'max:160'],
            'program' => ['nullable', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:1000'],
        ]);
        Testimonial::create([...$data, 'is_published' => true]);

        return response()->json(['message' => 'Testimonial published.'], 201);
    }

    public function enquiries()
    {
        return response()->json(['data' => ContactEnquiry::latest()->get()]);
    }

    public function updateEnquiry(Request $request, ContactEnquiry $enquiry)
    {
        $data = $request->validate(['status' => ['required', 'in:open,closed']]);
        $enquiry->update($data);

        return response()->json(['message' => 'Enquiry updated.']);
    }

    public function notify(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:4000'],
            'audience' => ['required', 'in:students,mentors,active'],
        ]);
        $users = match ($data['audience']) {
            'mentors' => User::where('role', 'mentor')->get(),
            'active' => User::whereIn('id', Enrollment::where('status', 'active')->pluck('user_id'))->get(),
            default => User::where('role', 'student')->get(),
        };
        foreach ($users as $user) {
            Hub::notify($user, 'broadcast', $data['title'], $data['body']);
        }
        Hub::log($request->user()->id, 'notification.broadcast', null, ['audience' => $data['audience'], 'count' => $users->count()]);

        return response()->json(['message' => 'Sent to '.$users->count().' people.']);
    }

    public function reports()
    {
        $revenue = Payment::query()
            ->select('program_id', DB::raw('sum(amount) as total'))
            ->where('status', 'paid')
            ->groupBy('program_id')
            ->get();
        $titles = InternshipProgram::whereIn('id', $revenue->pluck('program_id'))->pluck('title', 'id');

        return response()->json(['data' => [
            'revenue' => $revenue->map(fn ($row) => ['program' => $titles[$row->program_id] ?? 'Program', 'total' => (float) $row->total]),
            'enrollments' => Enrollment::select('status', DB::raw('count(*) as total'))->groupBy('status')->get(),
        ]]);
    }

    public function settings()
    {
        $keys = $this->settingKeys();
        $stored = Setting::whereIn('key', $keys)->pluck('value', 'key');
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = $stored[$key] ?? '';
        }

        return response()->json(['data' => $data]);
    }

    public function updateSettings(Request $request)
    {
        $incoming = $request->validate(['settings' => ['required', 'array']])['settings'];
        foreach ($this->settingKeys() as $key) {
            if (array_key_exists($key, $incoming)) {
                Setting::updateOrCreate(['key' => $key], ['value' => (string) $incoming[$key]]);
            }
        }
        Hub::log($request->user()->id, 'settings.updated');

        return response()->json(['message' => 'Settings saved.']);
    }

    private function programData(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:280'],
            'description' => ['required', 'string'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:52'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:366'],
            'fee' => ['required', 'numeric', 'min:0'],
            'skills' => ['required', 'array', 'min:1'],
            'skills.*' => ['string', 'max:80'],
            'outcomes' => ['required', 'array', 'min:1'],
            'outcomes.*' => ['string', 'max:240'],
            'project_details' => ['required', 'string'],
            'prerequisites' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['icon'] = $data['icon'] ?: 'bi-code-slash';
        $data['duration_days'] = $data['duration_days'] ?? ($data['duration_weeks'] * 7);
        $data['delivery_mode'] = 'Virtual / Online';

        return $data;
    }

    private function uniqueSlug(string $title, ?int $ignore = null): string
    {
        $base = Str::slug($title) ?: 'program';
        $slug = $base;
        $i = 2;
        while (InternshipProgram::where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function seedModules(InternshipProgram $program): void
    {
        $months = [
            [1, 'Month 1 · Fundamentals', 'Introduction, learning materials and the first practical exercises.'],
            [2, 'Month 2 · Practical implementation', 'Advanced concepts, technical assignments and a mini project.'],
            [3, 'Month 3 · Final project', 'Project requirements, development, documentation and final submission.'],
        ];
        foreach ($months as [$number, $title, $summary]) {
            \App\Models\ProgramMonth::create([
                'program_id' => $program->id,
                'month_number' => $number,
                'title' => $title,
                'summary' => $summary,
            ]);
            WeeklyModule::create([
                'program_id' => $program->id,
                'week_number' => $number,
                'month_number' => $number,
                'title' => $title,
                'description' => $summary,
            ]);
        }
    }

    private function settingKeys(): array
    {
        return ['email', 'phone', 'address', 'whatsapp', 'hours', 'tagline', 'ga_measurement_id', 'meta_pixel_id'];
    }
}
