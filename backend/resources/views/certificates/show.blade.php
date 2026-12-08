<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #0b1f3a; }
        .sheet { padding: 36px 48px; height: 100%; border: 14px solid #0b1f3a; box-sizing: border-box; }
        .rule { height: 4px; background: #1d4ed8; margin-top: 8px; }
        .kicker { letter-spacing: 3px; font-size: 12px; color: #1d4ed8; text-transform: uppercase; }
        h1 { font-size: 34px; margin: 8px 0 0; }
        h2 { font-size: 28px; margin: 12px 0; font-weight: normal; }
        p { font-size: 14px; line-height: 1.5; }
        table { width: 100%; margin-top: 18px; }
        .muted { color: #5c6b80; font-size: 12px; }
        img { width: 92px; height: 92px; }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="kicker">Tech Inclusive · Vadodara</div>
        <div class="rule"></div>
        <h1>Certificate of Completion</h1>
        <p>This is to certify that</p>
        <h2>{{ $certificate->user->name }}</h2>
        <p>
            has completed the <strong>{{ $certificate->program->title }}</strong> virtual internship
            ({{ $certificate->program->duration_weeks }} weeks), from
            {{ $certificate->start_date->format('d M Y') }} to {{ $certificate->end_date->format('d M Y') }},
            after the required modules, assignments and final project were evaluated.
        </p>
        <table>
            <tr>
                <td style="width: 120px;"><img src="{{ $qr }}" alt="QR"></td>
                <td>
                    <div class="muted">Certificate ID</div>
                    <strong>{{ $certificate->certificate_code }}</strong>
                    <div class="muted" style="margin-top: 8px;">Issued {{ $certificate->issue_date->format('d M Y') }}</div>
                    <div class="muted">Verify: {{ $verifyUrl }}</div>
                </td>
                <td style="text-align: right;">
                    <div style="margin-top: 28px; border-top: 1px solid #0b1f3a; display: inline-block; padding-top: 6px;">
                        Authorised signatory<br>
                        <span class="muted">Tech Inclusive</span>
                    </div>
                </td>
            </tr>
        </table>
        <p class="muted">Learn. Build. Get Certified. Payment alone does not create this certificate.</p>
    </div>
</body>
</html>
