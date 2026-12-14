<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ContactEnquiry;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\HubNotification;
use App\Models\InternshipBatch;
use App\Models\ModuleCompletion;
use App\Models\Payment;
use App\Models\OfferLetter;
use App\Models\ProjectSubmission;
use App\Models\Setting;
use App\Services\OfferLetterService;
use App\Services\ProgressService;
use App\Support\Hub;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function __construct(private ProgressService $progress, private OfferLetterService $offers) {}

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $enrollments = $user->enrollments()->with('program', 'batch')->latest()->get();
        $active = $enrollments->firstWhere('status', 'active') ?? $enrollments->first();
        $assignments = $active ? $this->progress->assignmentsFor($active) : collect();
        $submissions = AssignmentSubmission::where('user_id', $user->id)->whereIn('assignment_id', $assignments->pluck('id'))->get();
        $accepted = $this->progress->acceptedAssignmentStatuses();
        $project = $active ? ProjectSubmission::where('enrollment_id', $active->id)->latest()->first() : null;
        $certificate = Certificate::where('user_id', $user->id)->whereNull('revoked_at')->latest()->first();
        $offer = null;
        if ($active && $active->payment_status === 'paid') {
            try {
                $offer = $this->offers->issueIfAbsent($active);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $eligibility = $active ? $this->progress->eligibility($active) : ['eligible' => false, 'checks' => []];
        $remaining = $active?->end_date ? (int) max(0, today()->diffInDays($active->end_date, false)) : null;

        return response()->json(['data' => [
            'enrolled' => $enrollments->count(),
            'application_status' => $active->status ?? 'none',
            'payment_status' => $active->payment_status ?? 'unpaid',
            'progress' => $active->progress_percent ?? 0,
            'pending_assignments' => max(0, $assignments->count() - $submissions->whereIn('status', $accepted)->count()),
            'completed_assignments' => $submissions->whereIn('status', $accepted)->count(),
            'project_status' => $project->status ?? 'not submitted',
            'certificate_status' => $certificate ? 'issued' : ($eligibility['eligible'] ? 'eligible' : 'not issued'),
            'certificate_eligibility' => $eligibility,
            'program' => $active?->program?->title,
            'start_date' => optional($active?->start_date)->toDateString(),
            'end_date' => optional($active?->end_date)->toDateString(),
            'remaining_days' => $remaining,
            'months' => $active ? $this->progress->monthProgress($active) : [],
            'offer_letter' => $offer ? [
                'id' => $offer->id,
                'reference_no' => $offer->reference_no,
                'issue_date' => $offer->issue_date->toDateString(),
            ] : null,
            'internships' => $enrollments->map(fn ($row) => [
                'id' => $row->id,
                'program' => $row->program->title,
                'batch' => $row->batch?->name,
                'start_date' => optional($row->start_date)->toDateString(),
                'end_date' => optional($row->end_date)->toDateString(),
                'progress' => $row->progress_percent,
            ]),
        ]]);
    }

    public function enrollments(Request $request)
    {
        $rows = $request->user()->enrollments()->with('program', 'batch')->latest()->get();

        return response()->json(['data' => $rows->map(fn ($row) => $this->enrollmentPayload($row))]);
    }

    public function enroll(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:internship_programs,id'],
            'batch_id' => ['nullable', 'exists:internship_batches,id'],
        ]);
        $existing = Enrollment::where('user_id', $request->user()->id)
            ->where('program_id', $data['program_id'])
            ->whereIn('status', ['pending_payment', 'active', 'completed'])
            ->first();
        if ($existing) {
            return response()->json(['message' => 'You already have an application for this program.', 'enrollment' => $this->enrollmentPayload($existing)], 200);
        }

        $batch = null;
        if (! empty($data['batch_id'])) {
            $batch = InternshipBatch::withCount('enrollments')->findOrFail($data['batch_id']);
            if ((int) $batch->program_id !== (int) $data['program_id'] || $batch->status !== 'open' || $batch->enrollment_deadline->lt(today())) {
                return response()->json(['message' => 'That batch is not open for applications.'], 422);
            }
            if ($batch->enrollments_count >= $batch->max_students) {
                return response()->json(['message' => 'This batch is full.'], 422);
            }
        }

        $program = \App\Models\InternshipProgram::where('id', $data['program_id'])->where('is_active', true)->first();
        if (! $program) {
            return response()->json(['message' => 'That program is not open.'], 422);
        }

        $enrollment = Enrollment::create([
            'user_id' => $request->user()->id,
            'program_id' => $program->id,
            'batch_id' => $batch?->id,
            'status' => 'pending_payment',
            'payment_status' => 'unpaid',
        ]);
        Hub::notify($request->user(), 'enrollment', 'Application received', 'Pay the program fee to activate '.$program->title.'.');
        Hub::log($request->user()->id, 'enrollment.created', $enrollment);

        return response()->json([
            'message' => 'Application saved. Complete payment to activate the internship.',
            'enrollment' => $this->enrollmentPayload($enrollment->load('program', 'batch')),
        ], 201);
    }

    public function showEnrollment(Request $request, Enrollment $enrollment)
    {
        $this->own($request, $enrollment);
        $modules = $this->progress->modulesFor($enrollment);
        $done = ModuleCompletion::where('user_id', $request->user()->id)->whereIn('module_id', $modules->pluck('id'))->pluck('module_id');

        return response()->json(['data' => [
            ...$this->enrollmentPayload($enrollment->load('program', 'batch')),
            'months' => $this->progress->monthProgress($enrollment),
            'modules' => $modules->map(fn ($module) => [
                'id' => $module->id,
                'week_number' => $module->week_number,
                'month_number' => $module->month_number,
                'title' => $module->title,
                'description' => $module->description,
                'completed' => $done->contains($module->id),
            ]),
        ]]);
    }

    public function materials(Request $request)
    {
        $enrollments = $request->user()->enrollments()->where('payment_status', 'paid')->get();
        $modules = collect();
        foreach ($enrollments as $enrollment) {
            $modules = $modules->merge($this->progress->modulesFor($enrollment)->load('materials'));
        }
        $done = ModuleCompletion::where('user_id', $request->user()->id)->pluck('module_id');

        return response()->json(['data' => $modules->unique('id')->values()->map(fn ($module) => [
            'id' => $module->id,
            'week_number' => $module->week_number,
            'month_number' => $module->month_number,
            'title' => $module->title,
            'completed' => $done->contains($module->id),
            'materials' => $module->materials->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'type' => $item->type,
                'external_url' => $item->external_url,
                'file_url' => $item->downloadable && $item->file_path ? Storage::disk('public')->url($item->file_path) : null,
            ]),
        ])]);
    }

    public function completeModule(Request $request, int $module)
    {
        $owned = false;
        foreach ($request->user()->enrollments()->where('payment_status', 'paid')->get() as $enrollment) {
            if ($this->progress->modulesFor($enrollment)->contains('id', $module)) {
                $owned = true;
                $target = $enrollment;
            }
        }
        if (! $owned) {
            abort(403, 'That module is not on your internship.');
        }
        $pending = \App\Models\Lesson::where('module_id', $module)->where('published', true)
            ->whereDoesntHave('completions', fn ($query) => $query->where('user_id', $request->user()->id))
            ->exists();
        if ($pending) {
            return response()->json(['message' => 'Finish the published lessons in this module before marking it complete.'], 422);
        }
        ModuleCompletion::updateOrCreate(
            ['user_id' => $request->user()->id, 'module_id' => $module],
            ['completed_at' => now()]
        );
        $this->progress->recalculate($target);

        return response()->json(['message' => 'Module marked complete.']);
    }

    public function assignments(Request $request)
    {
        $rows = collect();
        foreach ($request->user()->enrollments()->where('payment_status', 'paid')->get() as $enrollment) {
            $rows = $rows->merge($this->progress->assignmentsFor($enrollment));
        }
        $rows = $rows->unique('id')->sortBy('deadline')->values();
        $subs = AssignmentSubmission::where('user_id', $request->user()->id)->whereIn('assignment_id', $rows->pluck('id'))->get()->keyBy('assignment_id');

        return response()->json(['data' => $rows->map(function ($item) use ($subs) {
            $sub = $subs->get($item->id);

            return [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'instructions' => $item->instructions,
                'objective' => $item->objective,
                'requirements' => $item->requirements,
                'expected_output' => $item->expected_output,
                'submission_guidelines' => $item->submission_guidelines,
                'week_number' => $item->week_number,
                'month_number' => $item->month_number,
                'deadline' => $item->deadline?->toDateString(),
                'total_marks' => $item->total_marks,
                'criteria' => $item->criteria,
                'submission' => $sub ? [
                    'status' => $sub->status,
                    'marks' => $sub->marks,
                    'feedback' => $sub->feedback,
                    'allow_resubmit' => $sub->allow_resubmit,
                    'github_url' => $sub->github_url,
                    'live_url' => $sub->live_url,
                    'has_file' => (bool) $sub->file_path,
                ] : null,
            ];
        })]);
    }

    public function submitAssignment(Request $request, Assignment $assignment)
    {
        $enrollment = $request->user()->enrollments()
            ->where('program_id', $assignment->program_id)
            ->where('payment_status', 'paid')
            ->when($assignment->batch_id, fn ($query) => $query->where('batch_id', $assignment->batch_id), fn ($query) => $query->whereNull('batch_id'))
            ->first();
        if (! $enrollment) {
            abort(403, 'This assignment is not assigned to you.');
        }
        $data = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'live_url' => ['nullable', 'url', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf,zip,doc,docx', 'max:10240'],
        ]);
        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)->where('user_id', $request->user()->id)->first();
        if ($existing && ! $existing->allow_resubmit && ! in_array($existing->status, ['rejected', 'corrections', 'needs_correction'], true)) {
            return response()->json(['message' => 'This submission is locked until an admin asks for a correction.'], 422);
        }
        $path = $request->file('file')?->store('assignment-submissions', 'local');
        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'user_id' => $request->user()->id],
            [
                'description' => $data['description'],
                'github_url' => $data['github_url'] ?? $existing?->github_url,
                'live_url' => $data['live_url'] ?? $existing?->live_url,
                'file_path' => $path ?: $existing?->file_path,
                'status' => Setting::getValue('admin_evaluation', '1') === '1' ? 'under_review' : 'submitted',
                'allow_resubmit' => false,
            ]
        );
        Hub::notify($request->user(), 'submission', 'Submission received', 'We received your assignment “'.$assignment->title.'”.');
        Hub::log($request->user()->id, 'assignment.submitted', $submission);

        return response()->json(['message' => 'Assignment submitted.']);
    }

    public function assignmentFile(Request $request, Assignment $assignment)
    {
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->where('user_id', $request->user()->id)->first();
        abort_unless($submission?->file_path, 404);

        return $this->downloadStored($submission->file_path, 'assignment-'.$assignment->id);
    }

    private function downloadStored(string $path, string $name)
    {
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->download($path, $name);
            }
        }
        abort(404);
    }

    public function projects(Request $request)
    {
        $enrollments = $request->user()->enrollments()->with('program')->where('payment_status', 'paid')->get();

        return response()->json(['data' => [
            'brief' => $enrollments->first()?->program->project_details,
            'enrollments' => $enrollments->map(fn ($row) => ['id' => $row->id, 'program' => $row->program->title]),
            'submissions' => ProjectSubmission::where('user_id', $request->user()->id)->latest()->get(),
        ]]);
    }

    public function submitProject(Request $request)
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'exists:enrollments,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'github_url' => ['required', 'url', 'max:255'],
            'demo_url' => ['nullable', 'url', 'max:255'],
            'technology_stack' => ['required', 'string', 'max:255'],
            'screenshots' => ['nullable', 'array', 'max:6'],
            'screenshots.*' => ['image', 'max:5120'],
            'report' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'presentation' => ['nullable', 'file', 'mimes:pdf,ppt,pptx', 'max:15360'],
        ]);
        $enrollment = Enrollment::where('id', $data['enrollment_id'])->where('user_id', $request->user()->id)->where('payment_status', 'paid')->first();
        if (! $enrollment) {
            abort(403, 'Choose one of your paid internships.');
        }
        $shots = [];
        foreach ($request->file('screenshots', []) as $file) {
            $shots[] = $file->store('projects', 'public');
        }
        $project = ProjectSubmission::create([
            'enrollment_id' => $enrollment->id,
            'user_id' => $request->user()->id,
            'program_id' => $enrollment->program_id,
            'title' => $data['title'],
            'description' => $data['description'],
            'github_url' => $data['github_url'],
            'demo_url' => $data['demo_url'] ?? null,
            'technology_stack' => $data['technology_stack'],
            'screenshots' => $shots,
            'report_path' => $request->file('report')?->store('projects', 'public'),
            'presentation_path' => $request->file('presentation')?->store('projects', 'public'),
            'status' => Setting::getValue('admin_evaluation', '1') === '1' ? 'under_review' : 'submitted',
        ]);
        Hub::notify($request->user(), 'project', 'Project submitted', 'Your project “'.$project->title.'” is waiting for review.');
        $this->progress->recalculate($enrollment);

        return response()->json(['message' => 'Project submitted.'], 201);
    }

    public function feedback(Request $request)
    {
        $rows = Evaluation::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();
        $mentors = \App\Models\User::whereIn('id', $rows->pluck('mentor_id'))->pluck('name', 'id');

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'kind' => class_basename($row->subject_type),
            'title' => $row->decision,
            'comments' => $row->comments,
            'marks' => $row->marks,
            'mentor' => $mentors[$row->mentor_id] ?? 'Mentor',
            'created_at' => $row->created_at->toDateTimeString(),
        ])]);
    }

    public function certificates(Request $request)
    {
        $rows = Certificate::with('program')->where('user_id', $request->user()->id)->latest()->get();
        $enrollments = $request->user()->enrollments()->with('program')->latest()->get();

        return response()->json([
            'data' => $rows->map(fn ($row) => [
                'id' => $row->id,
                'program' => $row->program->title,
                'certificate_id' => $row->certificate_code,
                'issue_date' => $row->issue_date->toDateString(),
                'start_date' => $row->start_date->toDateString(),
                'end_date' => $row->end_date->toDateString(),
                'revoked' => (bool) $row->revoked_at,
                'download_url' => '/student/certificates/'.$row->id.'/file',
            ]),
            'eligibility' => $enrollments->map(function ($enrollment) {
                $check = $this->progress->eligibility($enrollment);
                $issued = Certificate::where('enrollment_id', $enrollment->id)->whereNull('revoked_at')->latest()->first();

                return [
                    'program' => $enrollment->program->title,
                    'progress' => $enrollment->progress_percent,
                    'issued' => (bool) $issued,
                    'certificate_id' => $issued?->certificate_code,
                    'pending' => $check['pending'],
                ];
            }),
        ]);
    }

    public function certificateFile(Request $request, Certificate $certificate)
    {
        if ($certificate->user_id !== $request->user()->id) {
            abort(403, 'That certificate belongs to another student.');
        }
        if ($certificate->revoked_at) {
            abort(403, 'This certificate has been revoked.');
        }

        return app(\App\Services\CertificateService::class)->download($certificate);
    }

    public function payments(Request $request)
    {
        $rows = Payment::with('program')->where('user_id', $request->user()->id)->latest()->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'program' => $row->program->title,
            'amount' => $row->amount,
            'status' => $row->status,
            'receipt_no' => $row->receipt_no,
            'razorpay_order_id' => $row->razorpay_order_id,
            'receipt_url' => '/student/payments/'.$row->id.'/receipt',
        ])]);
    }

    public function receipt(Request $request, Payment $payment)
    {
        if ($payment->user_id !== $request->user()->id || $payment->status !== 'paid') {
            abort(403);
        }
        $pdf = Pdf::loadView('receipts.show', ['payment' => $payment->load('user', 'program')]);

        return $pdf->download(($payment->receipt_no ?: 'receipt').'.pdf');
    }

    public function notifications(Request $request)
    {
        $rows = HubNotification::where('user_id', $request->user()->id)->latest()->take(30)->get();

        return response()->json(['data' => $rows]);
    }

    public function support(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
        ]);
        $user = $request->user();
        ContactEnquiry::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->mobile ?: 'not provided',
            'subject' => $data['subject'],
            'message' => $data['message'],
            'consent' => true,
        ]);

        return response()->json(['message' => 'Support request sent.']);
    }

    public function offerLetters(Request $request)
    {
        $rows = OfferLetter::with('program')->where('user_id', $request->user()->id)->latest()->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'reference_no' => $row->reference_no,
            'program' => $row->program->title,
            'issue_date' => $row->issue_date->toDateString(),
            'start_date' => $row->start_date->toDateString(),
            'end_date' => $row->end_date->toDateString(),
            'current' => $row->superseded_at === null,
        ])]);
    }

    public function offerLetterFile(Request $request, OfferLetter $offerLetter)
    {
        if ($offerLetter->user_id !== $request->user()->id) {
            abort(403, 'That offer letter belongs to another student.');
        }
        if ($offerLetter->superseded_at) {
            abort(403, 'This offer letter was replaced. Download the current letter.');
        }

        return $this->offers->download($offerLetter);
    }

    private function own(Request $request, Enrollment $enrollment): void
    {
        if ($enrollment->user_id !== $request->user()->id) {
            abort(403, 'That internship belongs to another student.');
        }
    }

    private function enrollmentPayload(Enrollment $row): array
    {
        $row->loadMissing('program', 'batch');
        $check = $this->progress->eligibility($row);
        $issued = Certificate::where('enrollment_id', $row->id)->whereNull('revoked_at')->latest()->first();

        return [
            'id' => $row->id,
            'status' => $row->status,
            'payment_status' => $row->payment_status,
            'progress_percent' => $row->progress_percent,
            'start_date' => optional($row->start_date)->toDateString(),
            'end_date' => optional($row->end_date)->toDateString(),
            'program' => ['id' => $row->program->id, 'title' => $row->program->title, 'fee' => $row->program->fee],
            'batch' => $row->batch ? ['id' => $row->batch->id, 'name' => $row->batch->name] : null,
            'certificate' => $issued ? [
                'certificate_id' => $issued->certificate_code,
                'issue_date' => $issued->issue_date->toDateString(),
                'download_url' => '/student/certificates/'.$issued->id.'/file',
            ] : null,
            'certificate_pending' => $check['pending'],
        ];
    }
}
