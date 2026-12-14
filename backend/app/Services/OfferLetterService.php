<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\OfferLetter;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Hub;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OfferLetterService
{
    public function issueIfAbsent(Enrollment $enrollment, ?User $actor = null): ?OfferLetter
    {
        if ($enrollment->payment_status !== 'paid') {
            return null;
        }

        $current = OfferLetter::where('enrollment_id', $enrollment->id)->whereNull('superseded_at')->first();

        return $current ?: $this->issue($enrollment, $actor);
    }

    public function issue(Enrollment $enrollment, ?User $actor = null, ?string $reason = null): OfferLetter
    {
        return DB::transaction(function () use ($enrollment, $actor, $reason) {
            $locked = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            if ($locked->payment_status !== 'paid' || ! $locked->start_date || ! $locked->end_date) {
                throw ValidationException::withMessages([
                    'offer_letter' => 'An offer letter is issued only after a verified payment and confirmed internship dates.',
                ]);
            }

            $current = OfferLetter::where('enrollment_id', $locked->id)->whereNull('superseded_at')->lockForUpdate()->first();
            if ($current && $reason === null) {
                return $current;
            }
            if (! $current && $reason !== null) {
                throw ValidationException::withMessages([
                    'offer_letter' => 'There is no current offer letter to reissue.',
                ]);
            }
            if ($current) {
                $current->forceFill([
                    'superseded_at' => now(),
                    'current_enrollment_guard' => null,
                ])->save();
            }

            $payment = Payment::where('enrollment_id', $locked->id)->where('status', 'paid')->latest('id')->first();
            $letter = OfferLetter::create([
                'enrollment_id' => $locked->id,
                'user_id' => $locked->user_id,
                'program_id' => $locked->program_id,
                'reference_no' => $this->reference(),
                'issue_date' => now()->toDateString(),
                'start_date' => $locked->start_date->toDateString(),
                'end_date' => $locked->end_date->toDateString(),
                'fee' => $payment?->amount ?? $locked->program->fee,
                'file_path' => null,
                'issued_by' => $actor?->id,
                'reissue_reason' => $reason,
                'supersedes_id' => $current?->id,
                'current_enrollment_guard' => $locked->id,
            ]);

            $this->writePdf($letter);
            Hub::log($actor?->id ?? $locked->user_id, $reason ? 'offer_letter.reissued' : 'offer_letter.issued', $letter, [
                'reference_no' => $letter->reference_no,
                'enrollment_id' => $locked->id,
            ]);
            if ($reason) {
                Hub::notify($locked->user, 'offer_letter', 'Offer letter reissued', 'A new offer letter '.$letter->reference_no.' replaces the previous one.');
            } else {
                Hub::notify($locked->user, 'offer_letter', 'Offer letter ready', 'Your internship offer letter '.$letter->reference_no.' is ready to download. This confirms enrolment, not employment.');
            }

            return $letter;
        });
    }

    public function download(OfferLetter $letter)
    {
        $disk = Storage::disk('local');
        if (! $letter->file_path || ! $disk->exists($letter->file_path)) {
            abort(404, 'Offer letter file is not available.');
        }

        return $disk->download($letter->file_path, $letter->reference_no.'.pdf');
    }

    public function refreshStoredFile(OfferLetter $letter): void
    {
        $this->writePdf($letter);
    }

    private function writePdf(OfferLetter $letter): void
    {
        $letter->loadMissing('user.studentProfile', 'program', 'enrollment');
        if (! is_dir(storage_path('fonts'))) {
            mkdir(storage_path('fonts'), 0775, true);
        }
        $pdf = Pdf::loadView('offer-letters.show', [
            'letter' => $letter,
            'company' => [
                'email' => Setting::getValue('email', 'info@techinclusive.com'),
                'phone' => Setting::getValue('phone', '919974814949'),
                'address' => Setting::getValue('address', '422, 4th Floor, Orchid Plaza, Sama–Savli Road, Vadodara, Gujarat 390024'),
            ],
            'background' => $this->pngAsset('offer-bg.png'),
            'logo' => $this->pngAsset('logo-mark.png'),
            'seal' => $this->pngAsset('seal.png'),
            'fontPath' => str_replace('\\', '/', resource_path('certificates/GreatVibes-Regular.ttf')),
        ])->setPaper('a4', 'portrait');

        $path = 'offer-letters/'.$letter->reference_no.'.pdf';
        Storage::disk('local')->put($path, $pdf->output());
        $letter->update(['file_path' => $path]);
    }

    private function pngAsset(string $name): string
    {
        return 'data:image/png;base64,'.base64_encode((string) file_get_contents(resource_path('certificates/'.$name)));
    }

    private function reference(): string
    {
        do {
            $code = 'TIH-OL-'.now()->format('Y').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (OfferLetter::where('reference_no', $code)->exists());

        return $code;
    }
}
