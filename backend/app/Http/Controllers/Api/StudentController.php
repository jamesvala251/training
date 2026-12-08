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
use App\Models\ProjectSubmission;
use App\Services\ProgressService;
use App\Support\Hub;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function __construct(private ProgressService $progress) {}

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $enrollments = $user->enrollments()->with('program', 'batch')->latest()->get();
        $active = $enrollments->firstWhere('status', 'active') ?? $enrollments->first();
        $assignmentIds = Assignment::whereIn('batch_id', $enrollments->pluck('batch_id')->filter())->pluck('id');
        $submissions = AssignmentSubmission::where('user_id', $user->id)->whereIn('assignment_id', $assignmentIds)->get();
        $project = $active ? ProjectSubmission::where('enrollment_id', $active->id)->latest()->first() : null;
        $certificate = Certificate::where('user_id', $user->id)->whereNull('revoked_at')->latest()->first();

        return response()->json(['data' => [
            'enrolled' => $enrollments->count(),
            'application_status' => $active->status ?? 'none',
            'payment_status' => $active->payment_status ?? 'unpaid',
            'progress' => $active->progress_percent ?? 0,
            'pending_assignments' => max(0, $assignmentIds->count() - $submissions->where('status', 'approved')->count()),
            'completed_assignments' => $submissions->where('status', 'approved')->count(),
            'project_status' => $project->status ?? 'not submitted',
            'certificate_status' => $certificate ? 'issued' : 'not issued',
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
            'batch_id' => ['required', 'exists:internship_batches,id'],
        ]);
        $batch = InternshipBatch::withCount('enrollments')->findOrFail($data['batch_id']);
        if ((int) $batch->program_id !== (int) $data['program_id'] || $batch->status !== 'open' || $batch->enrollment_deadline->lt(today())) {
            return response()->json(['message' => 'That batch is not open for applications.'], 422);
        }
        if ($batch->enrollments_count >= $batch->max_students) {
            return response()->json(['message' => 'This batch is full.'], 422);
        }
        $existing = Enrollment::where('user_id', $request->user()->id)->where('batch_id', $batch->id)->first();
        if ($existing) {
            return response()->json(['message' => 'You already applied for this batch.', 'enrollment' => $this->enrollmentPayload($existing)], 200);
        }

        $enrollment = Enrollment::create([
            'user_id' => $request->user()->id,
            'program_id' => $batch->program_id,
            'batch_id' => $batch->id,
            'status' => 'pending_payment',
            'payment_status' => 'unpaid',
        ]);
        Hub::notify($request->user(), 'enrollment', 'Application received', 'Apply the program fee to activate '.$batch->name.'.');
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
            'modules' => $modules->map(fn ($module) => [
                'id' => $module->id,
                'week_number' => $module->week_number,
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
        ModuleCompletion::updateOrCreate(
            ['user_id' => $request->user()->id, 'module_id' => $module],
            ['completed_at' => now()]
        );
        $this->progress->recalculate($target);

        return response()->json(['message' => 'Module marked complete.']);
    }

    public function assignments(Request $request)
    {
        $batchIds = $request->user()->enrollments()->where('payment_status', 'paid')->pluck('batch_id');
        $rows = Assignment::whereIn('batch_id', $batchIds)->orderBy('deadline')->get();
        $subs = AssignmentSubmission::where('user_id', $request->user()->id)->whereIn('assignment_id', $rows->pluck('id'))->get()->keyBy('assignment_id');

        return response()->json(['data' => $rows->map(function ($item) use ($subs) {
            $sub = $subs->get($item->id);

            return [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'instructions' => $item->instructions,
                'week_number' => $item->week_number,
                'deadline' => $item->deadline->toDateString(),
                'total_marks' => $item->total_marks,
                'criteria' => $item->criteria,
                'submission' => $sub ? [
                    'status' => $sub->status,
                    'marks' => $sub->marks,
                    'feedback' => $sub->feedback,
                    'allow_resubmit' => $sub->allow_resubmit,
                    'github_url' => $sub->github_url,
                ] : null,
            ];
        })]);
    }

    public function submitAssignment(Request $request, Assignment $assignment)
    {
        $enrollment = $request->user()->enrollments()->where('batch_id', $assignment->batch_id)->where('payment_status', 'paid')->first();
        if (! $enrollment) {
            abort(403, 'This assignment is not assigned to you.');
        }
        $data = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf,zip', 'max:10240'],
        ]);
        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)->where('user_id', $request->user()->id)->first();
        if ($existing && ! $existing->allow_resubmit && $existing->status !== 'rejected' && $existing->status !== 'corrections') {
            return response()->json(['message' => 'This submission is locked. Ask your mentor if you need to resubmit.'], 422);
        }
        $path = $request->file('file')?->store('submissions', 'public');
        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'user_id' => $request->user()->id],
            [
                'description' => $data['description'],
                'github_url' => $data['github_url'] ?? $existing?->github_url,
                'file_path' => $path ?: $existing?->file_path,
                'status' => 'submitted',
                'allow_resubmit' => false,
            ]
        );
        Hub::notify($request->user(), 'submission', 'Submission received', 'We received your assignment “'.$assignment->title.'”.');
        Hub::log($request->user()->id, 'assignment.submitted', $submission);

        return response()->json(['message' => 'Assignment submitted.']);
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
            'screenshots' => $shots,
            'report_path' => $request->file('report')?->store('projects', 'public'),
            'presentation_path' => $request->file('presentation')?->store('projects', 'public'),
            'status' => 'submitted',
        ]);
        Hub::notify($request->user(), 'project', 'Project submitted', 'Your project “'.$project->title.'” is with your mentor.');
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

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'program' => $row->program->title,
            'certificate_id' => $row->certificate_code,
            'issue_date' => $row->issue_date->toDateString(),
            'revoked' => (bool) $row->revoked_at,
            'download_url' => '/student/certificates/'.$row->id.'/file',
        ])]);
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

    private function own(Request $request, Enrollment $enrollment): void
    {
        if ($enrollment->user_id !== $request->user()->id) {
            abort(403, 'That internship belongs to another student.');
        }
    }

    private function enrollmentPayload(Enrollment $row): array
    {
        $row->loadMissing('program', 'batch');

        return [
            'id' => $row->id,
            'status' => $row->status,
            'payment_status' => $row->payment_status,
            'progress_percent' => $row->progress_percent,
            'start_date' => optional($row->start_date)->toDateString(),
            'end_date' => optional($row->end_date)->toDateString(),
            'program' => ['id' => $row->program->id, 'title' => $row->program->title, 'fee' => $row->program->fee],
            'batch' => $row->batch ? ['id' => $row->batch->id, 'name' => $row->batch->name] : null,
        ];
    }
}
