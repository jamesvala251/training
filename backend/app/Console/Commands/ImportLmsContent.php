<?php

namespace App\Console\Commands;

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Assignment;
use App\Models\InternshipProgram;
use App\Models\Lesson;
use App\Models\ProgramMonth;
use App\Models\WeeklyModule;
use Illuminate\Console\Command;

class ImportLmsContent extends Command
{
    protected $signature = 'lms:import {slug?}';

    protected $description = 'Upsert text-based lessons, assignments and assessments without deleting student records';

    public function handle(): int
    {
        $only = $this->argument('slug');
        $files = glob(base_path('content/programs/*.php')) ?: [];
        sort($files);
        $count = 0;
        foreach ($files as $file) {
            $payload = require $file;
            $tracks = isset($payload['slug']) ? [$payload] : $payload;
            foreach ($tracks as $track) {
                if ($only && $track['slug'] !== $only) {
                    continue;
                }
                $program = InternshipProgram::where('slug', $track['slug'])->first();
                if (! $program) {
                    $this->warn('No program for '.$track['slug']);
                    continue;
                }
                $this->import($program, $track);
                $count++;
                $this->info('Imported '.$program->title);
            }
        }
        $this->info('Programs updated: '.$count);

        return self::SUCCESS;
    }

    private function import(InternshipProgram $program, array $track): void
    {
        $program->update([
            'project_details' => $track['project'],
            'require_lessons' => true,
            'require_assessments' => true,
            'duration_weeks' => 12,
            'duration_days' => $program->duration_days ?: 90,
        ]);

        foreach ($track['months'] as $month) {
            ProgramMonth::updateOrCreate(
                ['program_id' => $program->id, 'month_number' => $month['number']],
                ['title' => $month['title'], 'summary' => $month['summary']]
            );
        }

        foreach ($track['weeks'] as $week) {
            $module = WeeklyModule::updateOrCreate(
                ['program_id' => $program->id, 'batch_id' => null, 'week_number' => $week['week']],
                [
                    'month_number' => $week['month'],
                    'title' => $week['title'],
                    'description' => $week['description'],
                ]
            );
            foreach ($week['lessons'] as $index => $lesson) {
                $body = trim($lesson['body']);
                Lesson::updateOrCreate(
                    ['module_id' => $module->id, 'position' => $index + 1],
                    [
                        'title' => $lesson['title'],
                        'introduction' => $lesson['introduction'],
                        'objectives' => $lesson['objectives'],
                        'body' => $body,
                        'summary' => $lesson['summary'],
                        'checks' => $lesson['checks'] ?? [],
                        'published' => true,
                        'reading_minutes' => max(5, (int) ceil(str_word_count($body) / 180)),
                    ]
                );
            }
        }

        $legacy = Assignment::where('program_id', $program->id)->whereNull('batch_id')->where('title', 'Month 1 practical assignment')->first();
        if ($legacy && ! $legacy->submissions()->exists()) {
            $legacy->delete();
        }

        foreach ($track['assignments'] as $assignment) {
            Assignment::updateOrCreate(
                ['program_id' => $program->id, 'batch_id' => null, 'title' => $assignment['title']],
                [
                    'week_number' => $assignment['week'],
                    'month_number' => $assignment['month'],
                    'objective' => $assignment['objective'],
                    'description' => $assignment['description'],
                    'instructions' => $assignment['instructions'],
                    'requirements' => $assignment['requirements'],
                    'expected_output' => $assignment['expected_output'],
                    'submission_guidelines' => $assignment['guidelines'],
                    'deadline' => '2027-12-31',
                    'total_marks' => $assignment['marks'] ?? 100,
                    'criteria' => $assignment['criteria'],
                ]
            );
        }

        foreach ($track['assessments'] as $paper) {
            $assessment = Assessment::updateOrCreate(
                ['program_id' => $program->id, 'month_number' => $paper['month']],
                ['title' => $paper['title'], 'passing_percent' => $paper['passing'] ?? 60, 'published' => true]
            );
            foreach ($paper['questions'] as $index => $question) {
                AssessmentQuestion::updateOrCreate(
                    ['assessment_id' => $assessment->id, 'position' => $index + 1],
                    [
                        'type' => $question['type'],
                        'prompt' => $question['prompt'],
                        'options' => $question['options'] ?? null,
                        'answer' => $question['answer'],
                        'explanation' => $question['explanation'] ?? null,
                        'marks' => $question['marks'] ?? 1,
                    ]
                );
            }
        }
    }
}
