<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Hub;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    public function __construct(private ProgressService $progress) {}

    public function issue(Enrollment $enrollment, User $admin): Certificate
    {
        $check = $this->progress->eligibility($enrollment);
        if (! $check['eligible']) {
            throw ValidationException::withMessages([
                'certificate' => 'This student has not finished the required modules, assignments, project evaluation and mentor recommendation.',
            ]);
        }

        $code = $this->code();
        $url = Hub::frontend('verify-certificate/'.$code);
        $qr = (new QRCode(new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 5,
        ])))->render($url);

        $certificate = Certificate::create([
            'user_id' => $enrollment->user_id,
            'enrollment_id' => $enrollment->id,
            'program_id' => $enrollment->program_id,
            'certificate_code' => $code,
            'issue_date' => now()->toDateString(),
            'start_date' => $enrollment->start_date ?? $enrollment->batch->start_date,
            'end_date' => $enrollment->end_date ?? now()->toDateString(),
            'file_path' => null,
        ]);

        $pdf = Pdf::loadView('certificates.show', [
            'certificate' => $certificate->load('user', 'program'),
            'qr' => $qr,
            'verifyUrl' => $url,
        ])->setPaper('a4', 'landscape');

        $path = 'certificates/'.$code.'.pdf';
        Storage::disk('local')->put($path, $pdf->output());
        $certificate->update(['file_path' => $path]);

        $enrollment->update(['status' => 'completed']);
        Hub::notify($enrollment->user, 'certificate', 'Certificate issued', 'Your '.$enrollment->program->title.' certificate '.$code.' is ready to download.');
        Hub::log($admin->id, 'certificate.issued', $certificate);

        return $certificate;
    }

    public function revoke(Certificate $certificate, User $admin, string $reason): Certificate
    {
        $certificate->update([
            'revoked_at' => now(),
            'revoke_reason' => $reason,
            'revoked_by' => $admin->id,
        ]);
        Hub::log($admin->id, 'certificate.revoked', $certificate, ['reason' => $reason]);

        return $certificate;
    }

    public function relocatePublicFiles(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $moved = 0;

        if (! $public->directoryExists('certificates')) {
            return 0;
        }

        foreach ($public->files('certificates') as $path) {
            if (! str_ends_with(strtolower($path), '.pdf')) {
                continue;
            }
            $bytes = $public->get($path);
            $private->put($path, $bytes);
            if ($private->exists($path) && $private->size($path) === strlen($bytes)) {
                $public->delete($path);
                $moved++;
            }
        }

        return $moved;
    }

    public function download(Certificate $certificate)
    {
        $disk = Storage::disk('local');
        if (! $certificate->file_path || ! $disk->exists($certificate->file_path)) {
            abort(404, 'Certificate file is not available.');
        }

        return $disk->download($certificate->file_path, $certificate->certificate_code.'.pdf');
    }

    private function code(): string
    {
        do {
            $code = 'TIH-'.now()->format('Y').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (Certificate::where('certificate_code', $code)->exists());

        return $code;
    }
}
