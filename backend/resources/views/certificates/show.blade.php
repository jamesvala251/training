<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: "Great Vibes";
            src: url("{{ $fontPath }}") format("truetype");
        }
        @page { margin: 0; size: A4 landscape; }
        html, body { margin: 0; padding: 0; }
        body { font-family: "DejaVu Serif", serif; color: #2a2420; }
        .page {
            position: relative;
            width: 841pt;
            height: 594pt;
            overflow: hidden;
            background-image: url("{{ $background }}");
            background-repeat: no-repeat;
            background-size: 841pt 594pt;
            page-break-after: avoid;
            page-break-inside: avoid;
        }
        .badge { position: absolute; top: 16pt; right: 36pt; width: 72pt; height: 84pt; }
        .sheet { width: 841pt; height: 594pt; border-collapse: collapse; }
        .sheet td { padding: 0; text-align: center; vertical-align: middle; }
        .logo { width: 32pt; height: 31pt; }
        .brand { margin: 2pt 0 0; font-size: 16pt; color: #1c1c1c; line-height: 1; }
        .hub { margin: 1pt 0 0; font-size: 7pt; letter-spacing: 2pt; color: #8a1c2c; line-height: 1; }
        .hub span { color: #c6a15a; }
        .title-row { width: auto; margin: 0 auto; border-collapse: collapse; }
        .title-row td { vertical-align: middle; text-align: center; padding: 0; }
        .laurel { width: 32pt; height: 64pt; }
        .title-of { margin: 0; font-size: 20pt; font-weight: normal; color: #1c1c1c; line-height: 1; }
        .title-main { margin: 1pt 0 0; font-size: 22pt; color: #8a1c2c; line-height: 1; }
        .kicker { margin: 6pt 0 0; font-family: "DejaVu Sans", sans-serif; font-size: 8pt; letter-spacing: 2pt; color: #5c534c; line-height: 1; }
        .name { margin: 3pt 0 1pt; font-size: 26pt; color: #1c1c1c; line-height: 1; }
        .lead, .dates, .note { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.25; color: #3a342f; }
        .program { margin: 1pt 0; font-size: 14pt; color: #8a1c2c; line-height: 1.1; }
        .note { margin: 4pt 54pt 0; font-size: 9pt; }
        .foot { width: 760pt; margin: 8pt auto 0; border-collapse: collapse; }
        .foot td { vertical-align: middle; text-align: center; padding: 0; }
        .script { font-family: "Great Vibes", "DejaVu Serif", serif; font-size: 22pt; color: #2a2420; line-height: 1; }
        .role { font-family: "DejaVu Sans", sans-serif; font-size: 8pt; font-weight: bold; color: #8a1c2c; line-height: 1.1; }
        .org { font-family: "DejaVu Sans", sans-serif; font-size: 8pt; color: #5c534c; line-height: 1.1; }
        .seal { width: 68pt; height: 68pt; }
        .qr { width: 58pt; height: 58pt; }
        .id-label { font-family: "DejaVu Sans", sans-serif; font-size: 7pt; color: #5c534c; line-height: 1.1; }
        .id-pill { display: inline-block; margin-top: 1pt; padding: 1pt 6pt; background: #f6e3b0; border: 0.6pt solid #c6a15a; font-family: "DejaVu Sans", sans-serif; font-size: 8pt; font-weight: bold; color: #1c1c1c; }
        .verify { margin-top: 1pt; font-family: "DejaVu Sans", sans-serif; font-size: 7pt; color: #8a1c2c; line-height: 1.15; }
    </style>
</head>
<body>
    <div class="page">
        <img class="badge" src="{{ $badge }}" alt="">
        <table class="sheet">
            <tr>
                <td style="height: 78pt; padding-top: 18pt;">
                    <img class="logo" src="{{ $logo }}" alt="">
                    <div class="brand">Tech Inclusive</div>
                    <div class="hub"><span>——</span> INTERNSHIP HUB <span>——</span></div>
                </td>
            </tr>
            <tr>
                <td style="height: 78pt;">
                    <table class="title-row">
                        <tr>
                            <td><img class="laurel" src="{{ $laurel }}" alt=""></td>
                            <td style="padding: 0 8pt;">
                                <div class="title-of">Certificate of</div>
                                <div class="title-main">Internship Completion</div>
                            </td>
                            <td><img class="laurel" src="{{ $laurelRight }}" alt=""></td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="height: 168pt; vertical-align: top; padding-top: 4pt;">
                    <div class="kicker">THIS IS TO CERTIFY THAT</div>
                    <div class="name">{{ $certificate->user->name }}</div>
                    <p class="lead">has successfully completed a 3-month Internship in</p>
                    <div class="program">{{ $certificate->program->title }}</div>
                    <p class="dates">with Tech Inclusive Internship Hub, from {{ $certificate->start_date->format('d F Y') }} to {{ $certificate->end_date->format('d F Y') }}.</p>
                    <p class="note">During this internship, the candidate has completed the assigned training modules, practical exercises, assessments, submissions and final project as per the program requirements.</p>
                </td>
            </tr>
            <tr>
                <td style="height: 150pt; vertical-align: top;">
                    <table class="foot">
                        <tr>
                            <td style="width: 250pt;">
                                <div class="script">J.M. Vala</div>
                                <div class="role">Director</div>
                                <div class="org">Tech Inclusive</div>
                            </td>
                            <td style="width: 220pt;">
                                <img class="seal" src="{{ $seal }}" alt="">
                            </td>
                            <td style="width: 250pt;">
                                <img class="qr" src="{{ $qr }}" alt="">
                                <div class="id-label">Certificate ID</div>
                                <div class="id-pill">{{ $certificate->certificate_code }}</div>
                                <div class="verify">Verify at {{ $verifyHost }}/verify</div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
