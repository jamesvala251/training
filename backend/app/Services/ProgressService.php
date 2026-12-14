<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\ModuleCompletion;
use App\Models\ProgramMonth;
use App\Models\ProjectSubmission;
use App\Models\Setting;
use App\Models\WeeklyModule;
use Illuminate\Support\Collection;

class ProgressService
{
    public function modulesFor(Enrollment $enrollment): Collection
    {
        $batchModules = WeeklyModule::query()
            ->where('batch_id', $enrollment->batch_id)
            ->orderBy('week_number')
            ->get();

        if ($enrollment->batch_id && $batchModules->isNotEmpty()) {
            return $batchModules;
        }

        return WeeklyModule::query()
            ->where('program_id', $enrollment->program_id)
            ->whereNull('batch_id')
            ->orderBy('month_number')
            ->orderBy('week_number')
            ->get();
    }

    public function assignmentsFor(Enrollment $enrollment): Collection
    {
        return Assignment::query()
            ->where('program_id', $enrollment->program_id)
            ->when(
                $enrollment->batch_id,
                fn ($query) => $query->where('batch_id', $enrollment->batch_id),
                fn ($query) => $query->whereNull('batch_id')
            )
            ->orderBy('deadline')
            ->get();
    }

    public function recalculate(Enrollment $enrollment): Enrollment
    {
        $modules = $this->modulesFor($enrollment);
        $moduleTotal = $modules->count();
        $moduleDone = $moduleTotal
            ? ModuleCompletion::where('user_id', $enrollment->user_id)->whereIn('module_id', $modules->pluck('id'))->count()
            : 0;

        $assignments = $this->assignmentsFor($enrollment);
        $assignmentTotal = $assignments->count();
        $assignmentDone = $assignmentTotal
            ? AssignmentSubmission::where('user_id', $enrollment->user_id)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->whereIn('status', $this->acceptedAssignmentStatuses())
                ->count()
            : 0;

        $projectApproved = ProjectSubmission::where('enrollment_id', $enrollment->id)->where('status', 'approved')->exists();
        $lessonIds = $this->publishedLessonIds($modules);
        $lessonTotal = count($lessonIds);
        $lessonDone = $lessonTotal
            ? LessonCompletion::where('user_id', $enrollment->user_id)->whereIn('lesson_id', $lessonIds)->count()
            : 0;
        $assessments = Assessment::where('program_id', $enrollment->program_id)->where('published', true)->pluck('id');
        $assessmentTotal = $assessments->count();
        $assessmentDone = $assessmentTotal
            ? AssessmentAttempt::where('user_id', $enrollment->user_id)->whereIn('assessment_id', $assessments)->where('passed', true)->distinct('assessment_id')->count('assessment_id')
            : 0;

        $parts = [];
        if ($lessonTotal) {
            $parts[] = $lessonDone / $lessonTotal;
            $parts[] = $lessonDone / $lessonTotal;
        } elseif ($moduleTotal) {
            $parts[] = $moduleDone / $moduleTotal;
        }
        if ($assignmentTotal) {
            $parts[] = $assignmentDone / $assignmentTotal;
        }
        if ($assessmentTotal) {
            $parts[] = $assessmentDone / $assessmentTotal;
        }
        $parts[] = $projectApproved ? 1 : 0;

        $enrollment->progress_percent = (int) round((array_sum($parts) / max(1, count($parts))) * 100);
        $enrollment->save();

        return $enrollment;
    }

    public function monthProgress(Enrollment $enrollment): array
    {
        $modules = $this->modulesFor($enrollment);
        $done = ModuleCompletion::where('user_id', $enrollment->user_id)->whereIn('module_id', $modules->pluck('id'))->pluck('module_id');
        $months = ProgramMonth::where('program_id', $enrollment->program_id)->orderBy('month_number')->get();
        if ($months->isEmpty()) {
            $months = collect([1, 2, 3])->map(fn ($number) => (object) [
                'month_number' => $number,
                'title' => 'Month '.$number,
            ]);
        }

        return $months->map(function ($month) use ($modules, $done) {
            $monthModules = $modules->where('month_number', $month->month_number)->values();
            $total = $monthModules->count();
            $completed = $monthModules->filter(fn ($module) => $done->contains($module->id))->count();

            return [
                'month_number' => $month->month_number,
                'title' => $month->title,
                'total' => $total,
                'completed' => $completed,
                'percent' => $total ? (int) round(($completed / $total) * 100) : 0,
            ];
        })->values()->all();
    }

    public function eligibility(Enrollment $enrollment): array
    {
        $enrollment->loadMissing('program', 'user');
        $modules = $this->modulesFor($enrollment);
        $done = ModuleCompletion::where('user_id', $enrollment->user_id)->whereIn('module_id', $modules->pluck('id'))->count();
        $assignments = $this->assignmentsFor($enrollment);
        $approvedAssignments = $assignments->isEmpty()
            ? true
            : AssignmentSubmission::where('user_id', $enrollment->user_id)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->whereIn('status', $this->acceptedAssignmentStatuses())
                ->count() === $assignments->count();
        $projectApproved = ProjectSubmission::where('enrollment_id', $enrollment->id)->where('status', 'approved')->exists();
        $lessonIds = $this->publishedLessonIds($modules);
        $lessonsDone = count($lessonIds) === 0
            || LessonCompletion::where('user_id', $enrollment->user_id)->whereIn('lesson_id', $lessonIds)->count() === count($lessonIds);
        $assessments = Assessment::where('program_id', $enrollment->program_id)->where('published', true)->pluck('id');
        $assessmentsPassed = $assessments->isEmpty()
            || AssessmentAttempt::where('user_id', $enrollment->user_id)->whereIn('assessment_id', $assessments)->where('passed', true)->distinct('assessment_id')->count('assessment_id') === $assessments->count();
        $already = Certificate::where('enrollment_id', $enrollment->id)->whereNull('revoked_at')->exists();
        $durationComplete = $enrollment->early_completion_authorized_at !== null
            || ($enrollment->end_date !== null && $enrollment->end_date->lte(today()));
        $active = in_array($enrollment->status, ['active', 'completed'], true) && $enrollment->payment_status === 'paid';

        $checks = [
            'paid' => $enrollment->payment_status === 'paid',
            'active' => $active,
            'modules' => $modules->isNotEmpty() && $done === $modules->count(),
            'lessons' => ! $enrollment->program->require_lessons || $lessonsDone,
            'assignments' => $approvedAssignments,
            'assessments' => ! $enrollment->program->require_assessments || $assessmentsPassed,
            'project' => $projectApproved,
            'duration' => $durationComplete,
            'completion_approved' => $enrollment->completion_approved_at !== null,
            'not_issued' => ! $already,
        ];

        return [
            'eligible' => ! in_array(false, $checks, true),
            'checks' => $checks,
            'pending' => $this->pendingRequirements($checks),
        ];
    }

    public function pendingRequirements(array $checks): array
    {
        $labels = [
            'paid' => 'Payment is confirmed',
            'active' => 'Enrollment is active',
            'modules' => 'Required modules are completed',
            'lessons' => 'Required lessons are completed',
            'assignments' => 'Required assignments are approved',
            'assessments' => 'Monthly assessments meet the passing mark',
            'project' => 'The final project is approved',
            'duration' => 'The three-month training duration is complete',
            'completion_approved' => 'An administrator has approved completion',
        ];
        $pending = [];
        foreach ($labels as $key => $label) {
            if (array_key_exists($key, $checks) && $checks[$key] === false) {
                $pending[] = $label;
            }
        }

        return $pending;
    }

    public function acceptedAssignmentStatuses(): array
    {
        if (Setting::getValue('admin_evaluation', '1') === '1') {
            return ['approved'];
        }

        return ['approved', 'submitted', 'under_review'];
    }

    public function publishedLessonIds(Collection $modules): array
    {
        if ($modules->isEmpty()) {
            return [];
        }

        return Lesson::query()
            ->whereIn('module_id', $modules->pluck('id'))
            ->where('published', true)
            ->orderBy('module_id')
            ->orderBy('position')
            ->pluck('id')
            ->all();
    }

    public function syncModuleFromLessons(Enrollment $enrollment, WeeklyModule $module): void
    {
        $lessonIds = Lesson::where('module_id', $module->id)->where('published', true)->pluck('id');
        if ($lessonIds->isEmpty()) {
            return;
        }
        $done = LessonCompletion::where('user_id', $enrollment->user_id)->whereIn('lesson_id', $lessonIds)->count();
        if ($done === $lessonIds->count()) {
            ModuleCompletion::updateOrCreate(
                ['user_id' => $enrollment->user_id, 'module_id' => $module->id],
                ['completed_at' => now()]
            );
        }
    }
}
