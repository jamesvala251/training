<?php

require_once __DIR__.'/note.php';

function lesson_pack(
    string $title,
    string $intro,
    array $objectives,
    string $explain,
    string $concepts,
    string $steps,
    string $lang,
    string $code,
    string $mistake,
    string $practice,
    string $summary,
    string $question,
    string $answer
): array {
    return [
        'title' => $title,
        'introduction' => $intro,
        'objectives' => $objectives,
        'body' => lms_note($explain, $concepts, $steps, $lang, $code, $mistake, $practice),
        'summary' => $summary,
        'checks' => [['question' => $question, 'answer' => $answer]],
    ];
}
