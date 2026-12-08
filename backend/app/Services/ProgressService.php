<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\ModuleCompletion;
use App\Models\ProjectSubmission;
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

        if ($batchModules->isNotEmpty()) {
            return $batchModules;
        }

        return WeeklyModule::query()
            ->where('program_id', $enrollment->program_id)
            ->whereNull('batch_id')
            ->orderBy('week_number')
            ->get();
    }

    public function recalculate(Enrollment $enrollment): Enrollment
    {
        $modules = $this->modulesFor($enrollment);
        $moduleTotal = $modules->count();
        $moduleDone = $moduleTotal
            ? ModuleCompletion::where('user_id', $enrollment->user_id)->whereIn('module_id', $modules->pluck('id'))->count()
            : 0;

        $assignmentIds = Assignment::where('batch_id', $enrollment->batch_id)->pluck('id');
        $assignmentTotal = $assignmentIds->count();
        $assignmentDone = $assignmentTotal
            ? AssignmentSubmission::where('user_id', $enrollment->user_id)->whereIn('assignment_id', $assignmentIds)->where('status', 'approved')->count()
            : 0;

        $projectApproved = ProjectSubmission::where('enrollment_id', $enrollment->id)->where('status', 'approved')->exists();

        $parts = [];
        if ($moduleTotal) {
            $parts[] = $moduleDone / $moduleTotal;
        }
        if ($assignmentTotal) {
            $parts[] = $assignmentDone / $assignmentTotal;
        }
        $parts[] = $projectApproved ? 1 : 0;

        $enrollment->progress_percent = (int) round((array_sum($parts) / count($parts)) * 100);
        $enrollment->save();

        return $enrollment;
    }

    public function eligibility(Enrollment $enrollment): array
    {
        $enrollment->loadMissing('program', 'user');
        $modules = $this->modulesFor($enrollment);
        $done = ModuleCompletion::where('user_id', $enrollment->user_id)->whereIn('module_id', $modules->pluck('id'))->count();
        $assignmentIds = Assignment::where('batch_id', $enrollment->batch_id)->pluck('id');
        $approvedAssignments = $assignmentIds->isEmpty()
            ? true
            : AssignmentSubmission::where('user_id', $enrollment->user_id)->whereIn('assignment_id', $assignmentIds)->where('status', 'approved')->count() === $assignmentIds->count();
        $projectApproved = ProjectSubmission::where('enrollment_id', $enrollment->id)->where('status', 'approved')->exists();
        $already = Certificate::where('enrollment_id', $enrollment->id)->whereNull('revoked_at')->exists();

        $checks = [
            'paid' => $enrollment->payment_status === 'paid',
            'modules' => $modules->isNotEmpty() && $done === $modules->count(),
            'assignments' => $approvedAssignments,
            'project' => $projectApproved,
            'mentor' => $enrollment->recommended_at !== null,
            'not_issued' => ! $already,
        ];

        return [
            'eligible' => ! in_array(false, $checks, true),
            'checks' => $checks,
        ];
    }
}
