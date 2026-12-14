<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Models\WeeklyModule;

class LearningAccess
{
    public function paidEnrollment(User $user, int $programId): Enrollment
    {
        $enrollment = Enrollment::query()
            ->where('user_id', $user->id)
            ->where('program_id', $programId)
            ->where('payment_status', 'paid')
            ->whereIn('status', ['active', 'completed'])
            ->latest()
            ->first();

        abort_unless($enrollment, 403, 'Learning materials open after your payment is verified.');
        abort_if($enrollment->start_date && $enrollment->start_date->gt(today()), 403, 'This internship has not started.');

        return $enrollment;
    }

    public function lessonFor(User $user, Lesson $lesson): Enrollment
    {
        $lesson->loadMissing('module');
        abort_unless($lesson->published && $lesson->module, 404);
        $enrollment = $this->paidEnrollment($user, (int) $lesson->module->program_id);
        $modules = app(ProgressService::class)->modulesFor($enrollment);
        abort_unless($modules->contains('id', $lesson->module_id), 403, 'That lesson is not on your internship.');

        return $enrollment;
    }

    public function moduleFor(User $user, WeeklyModule $module): Enrollment
    {
        $enrollment = $this->paidEnrollment($user, (int) $module->program_id);
        abort_unless(app(ProgressService::class)->modulesFor($enrollment)->contains('id', $module->id), 403, 'That module is not on your internship.');

        return $enrollment;
    }
}
