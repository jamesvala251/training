<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\AssessmentQuestion;
use App\Models\Enrollment;
use App\Models\InternshipProgram;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\WeeklyModule;
use App\Services\LessonPdfService;
use App\Services\ProgressService;
use App\Support\Hub;
use Illuminate\Http\Request;

class AdminLmsController extends Controller
{
    public function __construct(private ProgressService $progress, private LessonPdfService $pdfs) {}

    public function tree(InternshipProgram $program)
    {
        $modules = WeeklyModule::with(['lessons' => fn ($query) => $query->orderBy('position')])
            ->where('program_id', $program->id)
            ->whereNull('batch_id')
            ->orderBy('month_number')
            ->orderBy('week_number')
            ->get();

        return response()->json(['data' => [
            'program' => [
                'id' => $program->id,
                'title' => $program->title,
                'require_lessons' => (bool) $program->require_lessons,
                'require_assessments' => (bool) $program->require_assessments,
                'project_details' => $program->project_details,
            ],
            'months' => $program->months()->orderBy('month_number')->get(),
            'modules' => $modules->map(fn (WeeklyModule $module) => [
                'id' => $module->id,
                'month_number' => $module->month_number,
                'week_number' => $module->week_number,
                'title' => $module->title,
                'description' => $module->description,
                'lessons' => $module->lessons->map(fn (Lesson $lesson) => [
                    'id' => $lesson->id,
                    'position' => $lesson->position,
                    'title' => $lesson->title,
                    'published' => $lesson->published,
                    'reading_minutes' => $lesson->reading_minutes,
                ]),
            ]),
            'assessments' => Assessment::withCount('questions')->where('program_id', $program->id)->orderBy('month_number')->get(),
        ]]);
    }

    public function updateRules(Request $request, InternshipProgram $program)
    {
        $data = $request->validate([
            'require_lessons' => ['required', 'boolean'],
            'require_assessments' => ['required', 'boolean'],
            'project_details' => ['required', 'string', 'max:8000'],
        ]);
        $program->update($data);
        Hub::log($request->user()->id, 'lms.rules', $program);

        return response()->json(['message' => 'Completion rules saved.']);
    }

    public function showLesson(Lesson $lesson)
    {
        $lesson->load('module.program');

        return response()->json(['data' => $this->lessonPayload($lesson)]);
    }

    public function saveLesson(Request $request, WeeklyModule $module)
    {
        abort_unless($module->batch_id === null, 422, 'Add lessons on the program curriculum, not a historical batch.');
        $lesson = $this->persist($request, $module, null);
        Hub::log($request->user()->id, 'lesson.created', $lesson);

        return response()->json(['data' => $this->lessonPayload($lesson)], 201);
    }

    public function updateLesson(Request $request, Lesson $lesson)
    {
        $lesson = $this->persist($request, $lesson->module, $lesson);
        Hub::log($request->user()->id, 'lesson.updated', $lesson);

        return response()->json(['data' => $this->lessonPayload($lesson)]);
    }

    public function lessonPdf(Lesson $lesson)
    {
        return $this->pdfs->lesson($lesson);
    }

    public function saveAssessment(Request $request, InternshipProgram $program)
    {
        $data = $request->validate([
            'month_number' => ['required', 'integer', 'min:1', 'max:12'],
            'title' => ['required', 'string', 'max:160'],
            'passing_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'published' => ['required', 'boolean'],
        ]);
        $assessment = Assessment::updateOrCreate(
            ['program_id' => $program->id, 'month_number' => $data['month_number']],
            $data
        );
        Hub::log($request->user()->id, 'assessment.saved', $assessment);

        return response()->json(['data' => $assessment]);
    }

    public function questions(Assessment $assessment)
    {
        return response()->json(['data' => $assessment->questions]);
    }

    public function saveQuestion(Request $request, Assessment $assessment)
    {
        $data = $this->questionData($request);
        $position = (int) $assessment->questions()->max('position') + 1;
        $question = $assessment->questions()->create([...$data, 'position' => $position]);

        return response()->json(['data' => $question], 201);
    }

    public function updateQuestion(Request $request, AssessmentQuestion $question)
    {
        $question->update($this->questionData($request));

        return response()->json(['data' => $question->fresh()]);
    }

    public function deleteQuestion(AssessmentQuestion $question)
    {
        $question->delete();

        return response()->json(['message' => 'Question removed.']);
    }

    public function progress(InternshipProgram $program)
    {
        $rows = Enrollment::with('user')->where('program_id', $program->id)->where('payment_status', 'paid')->latest()->limit(200)->get();

        return response()->json(['data' => $rows->map(function (Enrollment $enrollment) {
            $modules = $this->progress->modulesFor($enrollment);
            $lessonIds = $this->progress->publishedLessonIds($modules);
            $done = $lessonIds ? LessonCompletion::where('user_id', $enrollment->user_id)->whereIn('lesson_id', $lessonIds)->count() : 0;
            $assessments = Assessment::where('program_id', $enrollment->program_id)->where('published', true)->pluck('id');
            $passed = $assessments->isEmpty() ? 0 : AssessmentAttempt::where('user_id', $enrollment->user_id)->whereIn('assessment_id', $assessments)->where('passed', true)->distinct()->count('assessment_id');

            return [
                'enrollment_id' => $enrollment->id,
                'student' => $enrollment->user->name,
                'email' => $enrollment->user->email,
                'progress' => $enrollment->progress_percent,
                'lessons_completed' => $done,
                'lessons_total' => count($lessonIds),
                'assessments_passed' => $passed,
                'assessments_total' => $assessments->count(),
                'status' => $enrollment->status,
            ];
        })]);
    }

    private function persist(Request $request, WeeklyModule $module, ?Lesson $lesson): Lesson
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'introduction' => ['required', 'string', 'max:4000'],
            'objectives' => ['required', 'array', 'min:1'],
            'objectives.*' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:60000'],
            'summary' => ['required', 'string', 'max:4000'],
            'checks' => ['nullable', 'array'],
            'checks.*.question' => ['required_with:checks', 'string', 'max:500'],
            'checks.*.answer' => ['required_with:checks', 'string', 'max:1000'],
            'published' => ['required', 'boolean'],
        ]);
        $data['reading_minutes'] = max(4, (int) ceil(str_word_count(strip_tags($data['body'])) / 180));
        if ($lesson) {
            $lesson->update($data);

            return $lesson->fresh();
        }
        $position = (int) Lesson::where('module_id', $module->id)->max('position') + 1;

        return Lesson::create([...$data, 'module_id' => $module->id, 'position' => $position]);
    }

    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', 'in:mcq,short,practical'],
            'prompt' => ['required', 'string', 'max:2000'],
            'options' => ['nullable', 'array'],
            'options.*' => ['string', 'max:300'],
            'answer' => ['required', 'string', 'max:2000'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'marks' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        if ($data['type'] === 'mcq') {
            abort_unless(count($data['options'] ?? []) >= 2, 422, 'A multiple-choice question needs at least two options.');
            abort_unless(collect($data['options'])->contains($data['answer']), 422, 'The answer must match one option exactly.');
        }

        return $data;
    }

    private function lessonPayload(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'module_id' => $lesson->module_id,
            'title' => $lesson->title,
            'introduction' => $lesson->introduction,
            'objectives' => $lesson->objectives,
            'body' => $lesson->body,
            'summary' => $lesson->summary,
            'checks' => $lesson->checks ?? [],
            'published' => $lesson->published,
            'reading_minutes' => $lesson->reading_minutes,
            'program' => $lesson->module?->program?->title,
            'module' => $lesson->module?->title,
        ];
    }
}
