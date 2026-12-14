<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CompletionApproval;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\InternshipProgram;
use App\Models\OfferLetter;
use App\Models\ProgramMonth;
use App\Models\ProjectSubmission;
use App\Models\WeeklyModule;
use App\Services\CertificateService;
use App\Services\OfferLetterService;
use App\Services\ProgressService;
use App\Support\Hub;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminLearningController extends Controller
{
    public function __construct(
        private ProgressService $progress,
        private OfferLetterService $offers,
        private CertificateService $certificates,
    ) {}

    public function curriculum(InternshipProgram $program)
    {
        return response()->json(['data' => [
            'program' => [
                'id' => $program->id,
                'title' => $program->title,
                'fee' => $program->fee,
                'duration_days' => $program->duration_days,
                'duration_weeks' => $program->duration_weeks,
                'delivery_mode' => $program->delivery_mode,
            ],
            'months' => $program->months()->orderBy('month_number')->get(),
            'modules' => $program->modules()->whereNull('batch_id')->orderBy('month_number')->orderBy('week_number')->get(),
        ]]);
    }

    public function storeMonth(Request $request, InternshipProgram $program)
    {
        $data = $request->validate([
            'month_number' => ['required', 'integer', 'min:1', 'max:12'],
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:2000'],
        ]);
        $month = ProgramMonth::updateOrCreate(
            ['program_id' => $program->id, 'month_number' => $data['month_number']],
            ['title' => $data['title'], 'summary' => $data['summary']]
        );
        Hub::log($request->user()->id, 'program_month.saved', $month);

        return response()->json(['data' => $month]);
    }

    public function storeModule(Request $request, InternshipProgram $program)
    {
        $data = $request->validate([
            'month_number' => ['required', 'integer', 'min:1', 'max:12'],
            'week_number' => ['required', 'integer', 'min:1', 'max:16'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:4000'],
        ]);
        $module = WeeklyModule::create([
            ...$data,
            'program_id' => $program->id,
            'batch_id' => null,
        ]);
        Hub::log($request->user()->id, 'module.created', $module);

        return response()->json(['data' => $module], 201);
    }

    public function reviewSubmission(Request $request, AssignmentSubmission $submission)
    {
        $data = $this->reviewData($request);
        $submission->update([
            'marks' => $data['marks'],
            'feedback' => $data['comments'],
            'status' => $data['status'],
            'allow_resubmit' => $data['status'] === 'needs_correction',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        $this->record($request, $submission->user_id, $submission, $data);
        $enrollment = Enrollment::where('user_id', $submission->user_id)->where('program_id', $submission->assignment->program_id)->latest()->first();
        if ($enrollment) {
            $this->progress->recalculate($enrollment);
        }
        Hub::notify($submission->student, 'feedback', 'Assignment reviewed', $submission->assignment->title.' is '.$data['status'].'.');

        return response()->json(['message' => 'Review saved.']);
    }

    public function submissionFile(AssignmentSubmission $submission)
    {
        abort_unless($submission->file_path, 404);
        foreach (['local', 'public'] as $disk) {
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($submission->file_path)) {
                return \Illuminate\Support\Facades\Storage::disk($disk)->download($submission->file_path, 'submission-'.$submission->id);
            }
        }
        abort(404);
    }

    public function reviewProject(Request $request, ProjectSubmission $project)
    {
        $data = $this->reviewData($request);
        $project->update([
            'marks' => $data['marks'],
            'feedback' => $data['comments'],
            'status' => $data['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        $this->record($request, $project->user_id, $project, $data);
        $this->progress->recalculate($project->enrollment);
        Hub::notify($project->student, 'project', 'Project reviewed', $project->title.' is '.$data['status'].'.');

        return response()->json(['message' => 'Project review saved.']);
    }

    public function authorizeEarlyCompletion(Request $request, Enrollment $enrollment)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        if ($enrollment->payment_status !== 'paid') {
            throw ValidationException::withMessages(['enrollment' => 'Early completion applies only to a paid enrollment.']);
        }
        $enrollment->update([
            'early_completion_authorized_at' => now(),
            'early_completion_reason' => $data['reason'],
        ]);
        Hub::log($request->user()->id, 'enrollment.early_completion', $enrollment, ['reason' => $data['reason']]);

        return response()->json(['message' => 'Early completion authorized for this enrollment.']);
    }

    public function approveCompletion(Request $request, Enrollment $enrollment)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $check = $this->progress->eligibility($enrollment);
        $blocking = collect($check['checks'])->except(['completion_approved', 'not_issued'])->contains(false);
        if ($blocking) {
            throw ValidationException::withMessages([
                'enrollment' => 'Completion can be approved only after payment, lessons, modules, assignments, monthly assessments, the final project and the program duration are complete.',
            ]);
        }
        $enrollment->update([
            'completion_approved_at' => now(),
            'completion_approved_by' => $request->user()->id,
        ]);
        CompletionApproval::create([
            'enrollment_id' => $enrollment->id,
            'approved_by' => $request->user()->id,
            'decision' => 'approved',
            'note' => $data['note'] ?? null,
        ]);
        Hub::log($request->user()->id, 'enrollment.completion_approved', $enrollment);

        return response()->json(['message' => 'Completion approved. You can now issue the certificate.']);
    }

    public function offerLetters()
    {
        $rows = OfferLetter::with('user', 'program')->latest()->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'reference_no' => $row->reference_no,
            'student' => $row->user->name,
            'email' => $row->user->email,
            'program' => $row->program->title,
            'issue_date' => $row->issue_date->toDateString(),
            'start_date' => $row->start_date->toDateString(),
            'end_date' => $row->end_date->toDateString(),
            'current' => $row->superseded_at === null,
            'reissue_reason' => $row->reissue_reason,
            'enrollment_id' => $row->enrollment_id,
        ])]);
    }

    public function offerLetterFile(OfferLetter $offerLetter)
    {
        return $this->offers->download($offerLetter);
    }

    public function reissueOfferLetter(Request $request, OfferLetter $offerLetter)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        if ($offerLetter->superseded_at) {
            throw ValidationException::withMessages(['offer_letter' => 'Reissue the current letter, not a replaced copy.']);
        }
        $letter = $this->offers->issue($offerLetter->enrollment, $request->user(), $data['reason']);

        return response()->json(['message' => 'Offer letter '.$letter->reference_no.' issued.', 'data' => ['id' => $letter->id, 'reference_no' => $letter->reference_no]]);
    }

    public function reissueCertificate(Request $request, \App\Models\Certificate $certificate)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $replacement = $this->certificates->reissue($certificate, $request->user(), $data['reason']);

        return response()->json(['message' => 'Certificate '.$replacement->certificate_code.' issued.', 'data' => ['certificate_id' => $replacement->certificate_code]]);
    }

    public function submissions()
    {
        $rows = AssignmentSubmission::with('assignment', 'student')->latest()->limit(200)->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'title' => $row->assignment->title,
            'student' => $row->student->name,
            'status' => $row->status,
            'github_url' => $row->github_url,
            'live_url' => $row->live_url,
            'has_file' => (bool) $row->file_path,
            'description' => $row->description,
        ])]);
    }

    private function reviewData(Request $request): array
    {
        $data = $request->validate([
            'marks' => ['required', 'integer', 'min:0', 'max:100'],
            'comments' => ['required', 'string', 'max:4000'],
            'status' => ['required', 'in:approved,needs_correction,needs_improvement,under_review'],
        ]);
        if ($data['status'] === 'needs_improvement') {
            $data['status'] = 'needs_correction';
        }

        return $data;
    }

    private function record(Request $request, int $studentId, object $subject, array $data): void
    {
        $batchId = $subject instanceof ProjectSubmission
            ? $subject->enrollment->batch_id
            : Assignment::find($subject->assignment_id)?->batch_id;
        $enrollment = Enrollment::where('user_id', $studentId)
            ->when($batchId, fn ($query) => $query->where('batch_id', $batchId))
            ->latest()
            ->first();
        Evaluation::create([
            'mentor_id' => $request->user()->id,
            'user_id' => $studentId,
            'enrollment_id' => $enrollment?->id,
            'subject_type' => $subject::class,
            'subject_id' => $subject->id,
            'marks' => $data['marks'],
            'comments' => $data['comments'],
            'decision' => $data['status'],
        ]);
        Hub::log($request->user()->id, 'admin.review', $subject, ['status' => $data['status']]);
    }
}
