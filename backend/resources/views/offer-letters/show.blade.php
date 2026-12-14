<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: "Great Vibes";
            src: url("{{ $fontPath }}") format("truetype");
        }
        @page { margin: 0; size: A4 portrait; }
        html, body { margin: 0; padding: 0; }
        body { font-family: "DejaVu Serif", serif; color: #2a2420; }
        .page {
            width: 595pt;
            height: 841pt;
            overflow: hidden;
            background-image: url("{{ $background }}");
            background-repeat: no-repeat;
            background-size: 595pt 841pt;
            page-break-after: avoid;
            page-break-inside: avoid;
        }
        .sheet { width: 595pt; border-collapse: collapse; }
        .sheet td { padding: 0; text-align: center; }
        .logo { width: 34pt; height: 33pt; }
        .brand { margin: 3pt 0 0; font-size: 16pt; color: #1c1c1c; line-height: 1; }
        .hub { margin: 2pt 0 0; font-size: 7pt; letter-spacing: 2pt; color: #8a1c2c; line-height: 1; }
        .hub span { color: #c6a15a; }
        .rule { width: 180pt; margin: 8pt auto 0; border-top: 0.6pt solid #c6a15a; }
        .title { margin: 8pt 0 0; font-size: 20pt; color: #8a1c2c; line-height: 1; }
        .meta { margin: 6pt 0 0; font-family: "DejaVu Sans", sans-serif; font-size: 8pt; color: #5c534c; line-height: 1.3; }
        .body { padding: 14pt 58pt 0; text-align: left; font-family: "DejaVu Sans", sans-serif; font-size: 10.5pt; line-height: 1.45; color: #2a2420; }
        .body p { margin: 0 0 8pt; }
        .dear { font-family: "DejaVu Serif", serif; font-size: 13pt; margin-bottom: 8pt; }
        .facts { width: 460pt; margin: 4pt auto 0; border-collapse: collapse; }
        .facts td { text-align: left; vertical-align: top; padding: 5pt 8pt; border-bottom: 0.4pt solid #e4d7c4; font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; }
        .label { font-size: 7pt; letter-spacing: 0.6pt; color: #8a1c2c; text-transform: uppercase; }
        .sign { width: 460pt; margin: 16pt auto 0; border-collapse: collapse; }
        .sign td { vertical-align: middle; text-align: center; padding: 0; }
        .script { font-family: "Great Vibes", "DejaVu Serif", serif; font-size: 22pt; color: #2a2420; line-height: 1; }
        .role { font-family: "DejaVu Sans", sans-serif; font-size: 8pt; font-weight: bold; color: #8a1c2c; line-height: 1.15; }
        .org { font-family: "DejaVu Sans", sans-serif; font-size: 8pt; color: #5c534c; line-height: 1.15; }
        .seal { width: 64pt; height: 64pt; }
        .note { margin: 16pt 58pt 0; font-family: "DejaVu Sans", sans-serif; font-size: 8pt; line-height: 1.35; color: #5c534c; text-align: left; }
        .address { margin: 8pt 58pt 0; font-family: "DejaVu Sans", sans-serif; font-size: 7.5pt; line-height: 1.3; color: #8a1c2c; text-align: center; }
    </style>
</head>
<body>
    <div class="page">
        <table class="sheet">
            <tr>
                <td style="height: 118pt; padding-top: 36pt;">
                    <img class="logo" src="{{ $logo }}" alt="">
                    <div class="brand">Tech Inclusive</div>
                    <div class="hub"><span>——</span> INTERNSHIP HUB <span>——</span></div>
                    <div class="rule"></div>
                    <div class="title">Internship Offer Letter</div>
                    <div class="meta">Reference {{ $letter->reference_no }} · Issued {{ $letter->issue_date->format('d F Y') }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="body">
                        <p class="dear">Dear {{ $letter->user->name }},</p>
                        <p>We are pleased to offer you a place on the Internship Program at Tech Inclusive.</p>
                        <p>You are enrolled in <strong>{{ $letter->program->title }}</strong> for {{ $letter->program->durationLabel() }}, from <strong>{{ $letter->start_date->format('d F Y') }}</strong> to <strong>{{ $letter->end_date->format('d F Y') }}</strong>.</p>
                        <p>During this program you will complete the assigned lessons, practical assignments and a final project. A completion certificate is issued only after those requirements are met.</p>
                    </div>
                    <table class="facts">
                        <tr>
                            <td style="width: 50%;"><div class="label">Student</div>{{ $letter->user->name }}</td>
                            <td><div class="label">Email</div>{{ $letter->user->email }}</td>
                        </tr>
                        <tr>
                            <td><div class="label">College</div>{{ $letter->user->studentProfile?->college_name ?? '—' }}</td>
                            <td><div class="label">Course</div>{{ trim(($letter->user->studentProfile?->degree ?? '').' '.($letter->user->studentProfile?->branch ?? '')) ?: '—' }}</td>
                        </tr>
                        <tr>
                            <td><div class="label">Program</div>{{ $letter->program->title }}</td>
                            <td><div class="label">Duration</div>{{ $letter->program->durationLabel() }}</td>
                        </tr>
                        <tr>
                            <td><div class="label">Start date</div>{{ $letter->start_date->format('d F Y') }}</td>
                            <td><div class="label">End date</div>{{ $letter->end_date->format('d F Y') }}</td>
                        </tr>
                        <tr>
                            <td colspan="2"><div class="label">Program fee</div>INR {{ number_format((float) $letter->fee, 2) }}</td>
                        </tr>
                    </table>
                    <table class="sign">
                        <tr>
                            <td style="width: 280pt; text-align: left; padding-left: 8pt;">
                                <div class="script">J.M. Vala</div>
                                <div class="role">Director</div>
                                <div class="org">Tech Inclusive</div>
                            </td>
                            <td style="text-align: right; padding-right: 8pt;">
                                <img class="seal" src="{{ $seal }}" alt="">
                            </td>
                        </tr>
                    </table>
                    <p class="note">This letter confirms enrolment after verified payment. It is not an offer of employment, and it does not by itself award a completion certificate.</p>
                    @if ($letter->reissue_reason)
                        <p class="note">Reissued: {{ $letter->reissue_reason }}</p>
                    @endif
                    <div class="address">{{ $company['address'] }}<br>{{ $company['email'] }} · {{ $company['phone'] }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
