<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Hub;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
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
                'certificate' => 'This student has not finished the required modules, approved assignments, approved final project, program duration and completion approval. Payment alone does not issue a certificate.',
            ]);
        }

        $code = $this->code();
        $token = $this->token();
        $certificate = Certificate::create([
            'user_id' => $enrollment->user_id,
            'enrollment_id' => $enrollment->id,
            'program_id' => $enrollment->program_id,
            'certificate_code' => $code,
            'verification_token' => $token,
            'issue_date' => now()->toDateString(),
            'start_date' => $enrollment->start_date ?? $enrollment->batch?->start_date ?? now()->toDateString(),
            'end_date' => $enrollment->end_date ?? now()->toDateString(),
            'file_path' => null,
        ]);
        $this->storePdf($certificate);

        $enrollment->update(['status' => 'completed']);
        Hub::notify($enrollment->user, 'certificate', 'Certificate issued', 'Your '.$enrollment->program->title.' certificate '.$code.' is ready to download.');
        Hub::log($admin->id, 'certificate.issued', $certificate);

        return $certificate;
    }

    public function reissue(Certificate $certificate, User $admin, string $reason): Certificate
    {
        if ($certificate->revoked_at) {
            throw ValidationException::withMessages([
                'certificate' => 'Revoked certificates are kept for verification history. Issue a new certificate from the enrollment if the student is eligible.',
            ]);
        }

        $enrollment = $certificate->enrollment()->with('user')->firstOrFail();
        $code = $this->code();
        $token = $this->token();
        $replacement = DB::transaction(function () use ($certificate, $code, $token, $reason, $admin) {
            $created = Certificate::create([
            'user_id' => $certificate->user_id,
            'enrollment_id' => $certificate->enrollment_id,
            'program_id' => $certificate->program_id,
            'certificate_code' => $code,
            'verification_token' => $token,
            'issue_date' => now()->toDateString(),
            'start_date' => $certificate->start_date,
            'end_date' => $certificate->end_date,
            'file_path' => null,
            'reissued_from_id' => $certificate->id,
            'reissue_reason' => $reason,
        ]);
            $this->revoke($certificate, $admin, 'Reissued: '.$reason);

            return $created;
        });
        $this->storePdf($replacement);
        Hub::notify($enrollment->user, 'certificate', 'Certificate reissued', 'Your replacement certificate '.$code.' is ready to download.');
        Hub::log($admin->id, 'certificate.reissued', $replacement, [
            'reason' => $reason,
            'previous' => $certificate->certificate_code,
        ]);

        return $replacement;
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

    private function pngAsset(string $name): string
    {
        return 'data:image/png;base64,'.base64_encode((string) file_get_contents(resource_path('certificates/'.$name)));
    }

    public function verificationQr(string $url): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 8,
            'eccLevel' => EccLevel::H,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ])))->render($url);
    }

    public function refreshStoredFile(Certificate $certificate): void
    {
        $this->storePdf($certificate);
    }

    private function storePdf(Certificate $certificate): void
    {
        $certificate->loadMissing('user.studentProfile', 'program', 'enrollment');
        if (! is_dir(storage_path('fonts'))) {
            mkdir(storage_path('fonts'), 0775, true);
        }
        $url = Hub::certificateVerifyUrl($certificate->verification_token);
        $host = parse_url((string) config('app.certificate_public_url'), PHP_URL_HOST) ?: 'training.techinclusive.com';
        $pdf = Pdf::loadView('certificates.show', [
            'certificate' => $certificate,
            'qr' => $this->verificationQr($url),
            'verifyUrl' => $url,
            'verifyHost' => $host,
            'background' => $this->pngAsset('certificate-bg.png'),
            'logo' => $this->pngAsset('logo-mark.png'),
            'laurel' => $this->pngAsset('laurel.png'),
            'laurelRight' => $this->pngAsset('laurel-right.png'),
            'seal' => $this->pngAsset('seal.png'),
            'badge' => $this->pngAsset('badge.png'),
            'fontPath' => str_replace('\\', '/', resource_path('certificates/GreatVibes-Regular.ttf')),
        ])->setPaper('a4', 'landscape');

        $path = 'certificates/'.$certificate->certificate_code.'.pdf';
        Storage::disk('local')->put($path, $pdf->output());
        $certificate->update(['file_path' => $path]);
    }

    private function code(): string
    {
        $year = now()->format('Y');
        $prefix = 'TIH-'.$year.'-';
        $max = 0;
        foreach (Certificate::query()->where('certificate_code', 'like', $prefix.'%')->pluck('certificate_code') as $existing) {
            $suffix = substr($existing, strlen($prefix));
            if (ctype_digit($suffix)) {
                $max = max($max, (int) $suffix);
            }
        }

        $code = $prefix.str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
        if (Certificate::where('certificate_code', $code)->exists()) {
            throw new \RuntimeException('Could not allocate a unique certificate number.');
        }

        return $code;
    }

    private function token(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while (Certificate::where('verification_token', $token)->exists());

        return $token;
    }
}
