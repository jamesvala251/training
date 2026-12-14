<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\ProgramMonth;
use App\Models\ProjectSubmission;
use App\Models\ReadingProgress;
use App\Models\WeeklyModule;
use App\Services\LearningAccess;
use App\Services\LessonPdfService;
use App\Services\ProgressService;
use Illuminate\Http\Request;

class LearningController extends Controller
{
    public function __construct(
        private LearningAccess $access,
        private ProgressService $progress,
        private LessonPdfService $pdfs,
    ) {}

    public function home(Request $request)
    {
        $rows = $request->user()->enrollments()->with('program')->where('payment_status', 'paid')->whereIn('status', ['active', 'completed'])->latest()->get();

        return response()->json(['data' => $rows->map(fn (Enrollment $enrollment) => $this->summary($enrollment))]);
    }

    public function curriculum(Request $request, Enrollment $enrollment)
    {
        abort_unless($enrollment->user_id === $request->user()->id, 403);
        $this->access->paidEnrollment($request->user(), $enrollment->program_id);
        $enrollment->load('program');
        $modules = $this->progress->modulesFor($enrollment)->load(['lessons' => fn ($query) => $query->where('published', true)->orderBy('position')]);
        $doneLessons = LessonCompletion::where('user_id', $request->user()->id)->whereIn('lesson_id', $modules->flatMap->lessons->pluck('id'))->pluck('lesson_id');
        $doneModules = \App\Models\ModuleCompletion::where('user_id', $request->user()->id)->whereIn('module_id', $modules->pluck('id'))->pluck('module_id');
        $months = ProgramMonth::where('program_id', $enrollment->program_id)->orderBy('month_number')->get();

        return response()->json(['data' => [
            'enrollment_id' => $enrollment->id,
            'program' => $enrollment->program->title,
            'duration' => $enrollment->program->durationLabel(),
            'start_date' => optional($enrollment->start_date)->toDateString(),
            'end_date' => optional($enrollment->end_date)->toDateString(),
            'project' => $enrollment->program->project_details,
            'summary' => $this->summary($enrollment),
            'months' => $months->map(function ($month) use ($modules, $doneLessons, $doneModules) {
                $weeks = $modules->where('month_number', $month->month_number)->values();

                return [
                    'month_number' => $month->month_number,
                    'title' => $month->title,
                    'summary' => $month->summary,
                    'weeks' => $weeks->map(fn (WeeklyModule $module) => [
                        'id' => $module->id,
                        'week_number' => $module->week_number,
                        'title' => $module->title,
                        'description' => $module->description,
                        'completed' => $doneModules->contains($module->id),
                        'lessons' => $module->lessons->map(fn (Lesson $lesson) => [
                            'id' => $lesson->id,
                            'title' => $lesson->title,
                            'reading_minutes' => $lesson->reading_minutes,
                            'completed' => $doneLessons->contains($lesson->id),
                        ]),
                    ]),
                ];
            })->values(),
        ]]);
    }

    public function showLesson(Request $request, Lesson $lesson)
    {
        $enrollment = $this->access->lessonFor($request->user(), $lesson);
        $lesson->load('module.program');
        $modules = $this->progress->modulesFor($enrollment);
        $ordered = Lesson::query()
            ->whereIn('module_id', $modules->pluck('id'))
            ->where('published', true)
            ->get()
            ->sortBy(fn (Lesson $item) => sprintf('%03d-%03d', $modules->firstWhere('id', $item->module_id)?->week_number ?? 0, $item->position))
            ->values();
        $index = $ordered->search(fn (Lesson $item) => $item->id === $lesson->id);
        $reading = ReadingProgress::where('user_id', $request->user()->id)->where('lesson_id', $lesson->id)->first();

        return response()->json(['data' => [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'introduction' => $lesson->introduction,
            'objectives' => $lesson->objectives,
            'body' => $lesson->body,
            'summary' => $lesson->summary,
            'checks' => collect($lesson->checks ?? [])->map(fn ($check) => [
                'question' => $check['question'] ?? '',
                'answer' => $check['answer'] ?? '',
            ])->values(),
            'reading_minutes' => $lesson->reading_minutes,
            'program' => $lesson->module->program->title,
            'module' => $lesson->module->title,
            'week_number' => $lesson->module->week_number,
            'module_id' => $lesson->module_id,
            'completed' => LessonCompletion::where('user_id', $request->user()->id)->where('lesson_id', $lesson->id)->exists(),
            'progress_percent' => $reading->percent ?? 0,
            'previous_id' => $index > 0 ? $ordered[$index - 1]->id : null,
            'next_id' => $index !== false && $index < $ordered->count() - 1 ? $ordered[$index + 1]->id : null,
        ]]);
    }

    public function saveProgress(Request $request, Lesson $lesson)
    {
        $this->access->lessonFor($request->user(), $lesson);
        $data = $request->validate(['percent' => ['required', 'integer', 'min:0', 'max:100']]);
        ReadingProgress::updateOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id],
            ['percent' => $data['percent']]
        );

        return response()->json(['message' => 'Progress saved.']);
    }

    public function completeLesson(Request $request, Lesson $lesson)
    {
        $enrollment = $this->access->lessonFor($request->user(), $lesson);
        LessonCompletion::updateOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id],
            ['completed_at' => now()]
        );
        ReadingProgress::updateOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id],
            ['percent' => 100]
        );
        $this->progress->syncModuleFromLessons($enrollment, $lesson->module);
        $this->progress->recalculate($enrollment);

        return response()->json(['message' => 'Lesson marked complete.']);
    }

    public function lessonPdf(Request $request, Lesson $lesson)
    {
        $this->access->lessonFor($request->user(), $lesson);

        return $this->pdfs->lesson($lesson);
    }

    public function modulePdf(Request $request, WeeklyModule $module)
    {
        $this->access->moduleFor($request->user(), $module);

        return $this->pdfs->module($module);
    }

    public function assessments(Request $request)
    {
        $enrollments = $request->user()->enrollments()->where('payment_status', 'paid')->whereIn('status', ['active', 'completed'])->get();
        $programIds = $enrollments->pluck('program_id');
        $rows = Assessment::with('program')->whereIn('program_id', $programIds)->where('published', true)->orderBy('month_number')->get();
        $attempts = AssessmentAttempt::where('user_id', $request->user()->id)->whereIn('assessment_id', $rows->pluck('id'))->latest('id')->get()->groupBy('assessment_id');

        return response()->json(['data' => $rows->map(function (Assessment $assessment) use ($attempts) {
            $mine = $attempts->get($assessment->id, collect());
            $best = $mine->sortByDesc('percent')->first();

            return [
                'id' => $assessment->id,
                'program' => $assessment->program->title,
                'month_number' => $assessment->month_number,
                'title' => $assessment->title,
                'passing_percent' => $assessment->passing_percent,
                'attempts' => $mine->count(),
                'best_percent' => $best->percent ?? null,
                'passed' => (bool) $mine->firstWhere('passed', true),
            ];
        })]);
    }

    public function showAssessment(Request $request, Assessment $assessment)
    {
        $this->access->paidEnrollment($request->user(), $assessment->program_id);
        abort_unless($assessment->published, 404);
        $attempts = AssessmentAttempt::where('user_id', $request->user()->id)->where('assessment_id', $assessment->id)->latest('id')->get();

        return response()->json(['data' => [
            'id' => $assessment->id,
            'title' => $assessment->title,
            'month_number' => $assessment->month_number,
            'passing_percent' => $assessment->passing_percent,
            'questions' => $assessment->questions->map(fn ($question) => [
                'id' => $question->id,
                'type' => $question->type,
                'prompt' => $question->prompt,
                'options' => $question->options,
                'marks' => $question->marks,
            ]),
            'attempts' => $attempts->map(fn (AssessmentAttempt $attempt) => [
                'percent' => $attempt->percent,
                'passed' => $attempt->passed,
                'score' => $attempt->score,
                'max_score' => $attempt->max_score,
                'created_at' => optional($attempt->created_at)->toDateTimeString(),
                'review' => $attempt->answers,
            ]),
        ]]);
    }

    public function attemptAssessment(Request $request, Assessment $assessment)
    {
        $enrollment = $this->access->paidEnrollment($request->user(), $assessment->program_id);
        abort_unless($assessment->published, 404);
        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.value' => ['nullable', 'string', 'max:5000'],
        ]);
        $questions = $assessment->questions()->get();
        $given = collect($data['answers'])->keyBy('question_id');
        $score = 0;
        $max = 0;
        $review = [];
        foreach ($questions as $question) {
            $max += $question->marks;
            $value = trim((string) ($given->get($question->id)['value'] ?? ''));
            $correct = $this->matches($question->type, $value, $question->answer);
            if ($correct) {
                $score += $question->marks;
            }
            $review[] = [
                'question_id' => $question->id,
                'correct' => $correct,
                'your_answer' => $value,
                'expected' => $question->answer,
                'explanation' => $question->explanation,
            ];
        }
        $percent = $max ? (int) round(($score / $max) * 100) : 0;
        $attempt = AssessmentAttempt::create([
            'user_id' => $request->user()->id,
            'assessment_id' => $assessment->id,
            'score' => $score,
            'max_score' => $max,
            'percent' => $percent,
            'passed' => $percent >= $assessment->passing_percent,
            'answers' => $review,
            'created_at' => now(),
        ]);
        $this->progress->recalculate($enrollment);

        return response()->json([
            'message' => $attempt->passed ? 'You passed this assessment.' : 'This attempt is below the passing mark. You can try again.',
            'data' => ['percent' => $percent, 'passed' => $attempt->passed, 'score' => $score, 'max_score' => $max, 'review' => $review],
        ]);
    }

    private function matches(string $type, string $value, string $answer): bool
    {
        $value = mb_strtolower(trim($value));
        if ($value === '') {
            return false;
        }
        $accepted = array_values(array_filter(array_map(fn ($part) => mb_strtolower(trim($part)), explode('||', $answer))));
        if ($type === 'practical') {
            return collect($accepted)->contains(fn ($part) => $part !== '' && str_contains($value, $part));
        }
        if ($type === 'short') {
            return collect($accepted)->contains(function ($part) use ($value) {
                if ($part === '') {
                    return false;
                }
                if ($value === $part) {
                    return true;
                }

                return mb_strlen($part) >= 4 && str_contains($value, $part);
            });
        }

        return in_array($value, $accepted, true);
    }

    private function summary(Enrollment $enrollment): array
    {
        $enrollment->loadMissing('program');
        $modules = $this->progress->modulesFor($enrollment);
        $lessonIds = $this->progress->publishedLessonIds($modules);
        $lessonDone = $lessonIds
            ? LessonCompletion::where('user_id', $enrollment->user_id)->whereIn('lesson_id', $lessonIds)->count()
            : 0;
        $moduleDone = \App\Models\ModuleCompletion::where('user_id', $enrollment->user_id)->whereIn('module_id', $modules->pluck('id'))->count();
        $assignments = $this->progress->assignmentsFor($enrollment);
        $approved = $assignments->isEmpty() ? 0 : AssignmentSubmission::where('user_id', $enrollment->user_id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->whereIn('status', $this->progress->acceptedAssignmentStatuses())
            ->count();
        $project = ProjectSubmission::where('enrollment_id', $enrollment->id)->latest()->first();
        $assessments = Assessment::where('program_id', $enrollment->program_id)->where('published', true)->pluck('id');
        $passed = $assessments->isEmpty() ? 0 : AssessmentAttempt::where('user_id', $enrollment->user_id)->whereIn('assessment_id', $assessments)->where('passed', true)->distinct()->count('assessment_id');

        return [
            'enrollment_id' => $enrollment->id,
            'program' => $enrollment->program->title,
            'duration' => $enrollment->program->durationLabel(),
            'start_date' => optional($enrollment->start_date)->toDateString(),
            'end_date' => optional($enrollment->end_date)->toDateString(),
            'progress' => $enrollment->progress_percent,
            'lessons_completed' => $lessonDone,
            'lessons_total' => count($lessonIds),
            'modules_completed' => $moduleDone,
            'modules_total' => $modules->count(),
            'modules_pending' => max(0, $modules->count() - $moduleDone),
            'assignments_completed' => $approved,
            'assignments_total' => $assignments->count(),
            'assessments_passed' => $passed,
            'assessments_total' => $assessments->count(),
            'project_status' => $project->status ?? 'not submitted',
        ];
    }
}
