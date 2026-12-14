<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 48px 42px 64px; }
        body { font-family: DejaVu Sans, sans-serif; color: #202534; font-size: 12px; line-height: 1.55; }
        .brand { color: #14213D; font-size: 13px; letter-spacing: 1px; text-transform: uppercase; }
        .mark { display: inline-block; background: #14213D; color: #fff; font-weight: bold; padding: 4px 7px; margin-right: 8px; }
        h1 { font-size: 22px; color: #14213D; margin: 8px 0 4px; }
        h2 { font-size: 15px; color: #14213D; margin: 16px 0 6px; }
        h3 { font-size: 13px; color: #14213D; margin: 12px 0 4px; }
        .muted { color: #687386; font-size: 11px; }
        .rule { height: 3px; background: #4263EB; margin: 8px 0 14px; }
        ul, ol { margin: 6px 0 10px; padding-left: 18px; }
        pre { background: #F4F6FB; border: 1px solid #E8EBF2; padding: 8px; font-size: 10px; white-space: pre-wrap; }
        code { font-family: DejaVu Sans Mono, monospace; }
        .footer { position: fixed; bottom: -36px; left: 0; right: 0; color: #687386; font-size: 10px; }
    </style>
</head>
<body>
    <div class="footer">Tech Inclusive Internship Hub · Study notes · Not for redistribution as a separate course</div>
    <div class="brand"><span class="mark">TI</span> Tech Inclusive</div>
    <div class="muted">{{ $program }}</div>
    <h1>{{ $title }}</h1>
    <div class="muted">{{ $module }}</div>
    <div class="rule"></div>
    @if (count($sections) > 1)
        <h2>Contents</h2>
        <ol>
            @foreach ($sections as $section)
                <li>{{ $section['title'] }}</li>
            @endforeach
        </ol>
    @endif
    @php
        $pages = count($sections) ? $sections : [[
            'title' => $title,
            'introduction' => $introduction,
            'objectives' => $objectives,
            'body' => $body,
            'summary' => $summary,
        ]];
    @endphp
    @foreach ($pages as $section)
        @if (count($sections))
            <h2>{{ $section['title'] }}</h2>
        @endif
        <p>{{ $section['introduction'] }}</p>
        @if (!empty($section['objectives']))
            <h3>Learning objectives</h3>
            <ul>
                @foreach ($section['objectives'] as $objective)
                    <li>{{ $objective }}</li>
                @endforeach
            </ul>
        @endif
        {!! $section['body'] !!}
        @if ($section['summary'])
            <h3>Summary</h3>
            <p>{{ $section['summary'] }}</p>
        @endif
    @endforeach
    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
                $font = $fontMetrics->getFont('DejaVu Sans');
                $canvas->text(460, 800, $pageNumber.' / '.$pageCount, $font, 9);
            });
        }
    </script>
</body>
</html>
