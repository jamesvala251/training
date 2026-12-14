<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\WeeklyModule;
use App\Support\Markdown;
use Barryvdh\DomPDF\Facade\Pdf;

class LessonPdfService
{
    public function lesson(Lesson $lesson)
    {
        $lesson->loadMissing('module.program');
        $pdf = Pdf::loadView('lessons.notes', [
            'program' => $lesson->module->program->title,
            'module' => 'Week '.$lesson->module->week_number.' · '.$lesson->module->title,
            'title' => $lesson->title,
            'introduction' => $lesson->introduction,
            'objectives' => $lesson->objectives ?? [],
            'body' => Markdown::toHtml($lesson->body),
            'summary' => $lesson->summary,
            'sections' => [],
        ])->setPaper('a4');

        return $pdf->download($this->filename($lesson->title));
    }

    public function module(WeeklyModule $module)
    {
        $module->loadMissing('program');
        $lessons = $module->lessons()->where('published', true)->orderBy('position')->get();
        abort_if($lessons->isEmpty(), 404, 'This module has no published notes.');
        $pdf = Pdf::loadView('lessons.notes', [
            'program' => $module->program->title,
            'module' => 'Week '.$module->week_number.' · '.$module->title,
            'title' => $module->title,
            'introduction' => $module->description,
            'objectives' => [],
            'body' => '',
            'summary' => '',
            'sections' => $lessons->map(fn (Lesson $lesson) => [
                'title' => $lesson->title,
                'introduction' => $lesson->introduction,
                'objectives' => $lesson->objectives ?? [],
                'body' => Markdown::toHtml($lesson->body),
                'summary' => $lesson->summary,
            ])->all(),
        ])->setPaper('a4');

        return $pdf->download($this->filename($module->title));
    }

    private function filename(string $title): string
    {
        $slug = str($title)->slug()->toString();

        return ($slug !== '' ? $slug : 'study-notes').'.pdf';
    }
}
