<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\InternshipBatch;
use App\Models\ProjectSubmission;
use App\Services\ProgressService;
use App\Support\Hub;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MentorController extends Controller
{
    public function __construct(private ProgressService $progress) {}

    public function dashboard(Request $request)
    {
        $batches = InternshipBatch::where('mentor_id', $request->user()->id)->pluck('id');
        $students = Enrollment::whereIn('batch_id', $batches)->count();

        return response()->json(['data' => [
            'batches' => $batches->count(),
            'students' => $students,
            'pending_assignments' => AssignmentSubmission::where('status', 'submitted')->whereHas('assignment', fn ($q) => $q->whereIn('batch_id', $batches))->count(),
            'pending_projects' => ProjectSubmission::where('status', 'submitted')->whereHas('enrollment', fn ($q) => $q->whereIn('batch_id', $batches))->count(),
        ]]);
    }

    public function batches(Request $request)
    {
        $rows = InternshipBatch::with('program')->withCount('enrollments')->where('mentor_id', $request->user()->id)->get();

        return response()->json(['data' => $rows->map(fn ($batch) => [
            'id' => $batch->id,
            'name' => $batch->name,
            'program' => $batch->program->title,
            'start_date' => $batch->start_date->toDateString(),
            'end_date' => $batch->end_date->toDateString(),
            'students' => $batch->enrollments_count,
        ])]);
    }

    public function showBatch(Request $request, InternshipBatch $batch)
    {
        $this->guard($request, $batch);
        $students = $batch->enrollments()->with('user')->get()->map(fn ($row) => [
            'id' => $row->id,
            'name' => $row->user->name,
            'email' => $row->user->email,
            'progress' => $row->progress_percent,
            'payment_status' => $row->payment_status,
            'recommended' => (bool) $row->recommended_at,
        ]);

        return response()->json(['data' => ['batch' => ['name' => $batch->name], 'students' => $students]]);
    }

    public function submissions(Request $request)
    {
        $batchIds = InternshipBatch::where('mentor_id', $request->user()->id)->pluck('id');
        $rows = AssignmentSubmission::with('assignment.batch.program', 'student')
            ->whereHas('assignment', fn ($q) => $q->whereIn('batch_id', $batchIds))
            ->latest()
            ->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'assignment' => $row->assignment->title,
            'program' => $row->assignment->batch->program->title,
            'student' => $row->student->name,
            'description' => $row->description,
            'github_url' => $row->github_url,
            'file_url' => $row->file_path ? Storage::disk('public')->url($row->file_path) : null,
            'status' => $row->status,
        ])]);
    }

    public function reviewSubmission(Request $request, AssignmentSubmission $submission)
    {
        $submission->load('assignment.batch', 'student');
        $this->guard($request, $submission->assignment->batch);
        $data = $this->reviewData($request);
        if ($data['marks'] > $submission->assignment->total_marks) {
            return response()->json(['message' => 'Marks cannot exceed the assignment total.'], 422);
        }
        $submission->update([
            'marks' => $data['marks'],
            'feedback' => $data['comments'],
            'status' => $data['status'],
            'allow_resubmit' => in_array($data['status'], ['rejected', 'corrections'], true),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        $this->record($request, $submission->student, $submission->assignment->batch_id, $submission, $data);
        $enrollment = Enrollment::where('user_id', $submission->user_id)->where('batch_id', $submission->assignment->batch_id)->first();
        if ($enrollment) {
            $this->progress->recalculate($enrollment);
        }
        Hub::notify($submission->student, 'feedback', 'Assignment reviewed', $submission->assignment->title.': '.$data['comments']);

        return response()->json(['message' => 'Review saved.']);
    }

    public function projects(Request $request)
    {
        $batchIds = InternshipBatch::where('mentor_id', $request->user()->id)->pluck('id');
        $rows = ProjectSubmission::with('student', 'program', 'enrollment')
            ->whereHas('enrollment', fn ($q) => $q->whereIn('batch_id', $batchIds))
            ->latest()->get();

        return response()->json(['data' => $rows->map(fn ($row) => [
            'id' => $row->id,
            'title' => $row->title,
            'description' => $row->description,
            'github_url' => $row->github_url,
            'demo_url' => $row->demo_url,
            'student' => $row->student->name,
            'program' => $row->program->title,
            'status' => $row->status,
        ])]);
    }

    public function reviewProject(Request $request, ProjectSubmission $project)
    {
        $project->load('enrollment.batch', 'student');
        $this->guard($request, $project->enrollment->batch);
        $data = $this->reviewData($request);
        $project->update([
            'marks' => $data['marks'],
            'feedback' => $data['comments'],
            'status' => $data['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        $this->record($request, $project->student, $project->enrollment->batch_id, $project, $data);
        $this->progress->recalculate($project->enrollment);
        Hub::notify($project->student, 'project', 'Project reviewed', $project->title.' is '.$data['status'].'. '.$data['comments']);

        return response()->json(['message' => 'Project review saved.']);
    }

    public function recommend(Request $request, Enrollment $enrollment)
    {
        $enrollment->load('batch', 'user', 'program');
        $this->guard($request, $enrollment->batch);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        $enrollment->update(['recommended_at' => now(), 'recommendation_note' => $data['note']]);
        Hub::notify($enrollment->user, 'recommendation', 'Mentor recommendation', 'Your mentor recommended you for the '.$enrollment->program->title.' certificate. An admin still issues it.');
        Hub::log($request->user()->id, 'enrollment.recommended', $enrollment);

        return response()->json(['message' => 'Recommendation recorded.']);
    }

    private function guard(Request $request, InternshipBatch $batch): void
    {
        if ($batch->mentor_id !== $request->user()->id) {
            abort(403, 'This batch is assigned to another mentor.');
        }
    }

    private function reviewData(Request $request): array
    {
        return $request->validate([
            'marks' => ['required', 'integer', 'min:0'],
            'comments' => ['required', 'string', 'max:4000'],
            'status' => ['required', 'in:approved,rejected,corrections'],
        ]);
    }

    private function record(Request $request, $student, int $batchId, object $subject, array $data): void
    {
        $enrollment = Enrollment::where('user_id', $student->id)->where('batch_id', $batchId)->first();
        Evaluation::create([
            'mentor_id' => $request->user()->id,
            'user_id' => $student->id,
            'enrollment_id' => $enrollment?->id,
            'subject_type' => $subject::class,
            'subject_id' => $subject->id,
            'marks' => $data['marks'],
            'comments' => $data['comments'],
            'decision' => $data['status'],
        ]);
        Hub::log($request->user()->id, 'evaluation.saved', $subject, ['status' => $data['status']]);
    }
}
