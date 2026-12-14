<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\ContactEnquiry;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\InternshipProgram;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return response()->json([
            'stats' => $this->stats(),
            'programs' => InternshipProgram::where('is_active', true)->orderBy('title')->get()->map(fn ($p) => $this->card($p)),
            'testimonials' => Testimonial::where('is_published', true)->latest()->take(6)->get(),
            'faqs' => Faq::where('is_published', true)->orderBy('sort_order')->get(),
            'settings' => $this->publicSettings(),
        ]);
    }

    public function programs()
    {
        $programs = InternshipProgram::where('is_active', true)->orderBy('title')->get()->map(fn ($p) => $this->card($p));

        return response()->json(['data' => $programs]);
    }

    public function program(string $slug)
    {
        $program = InternshipProgram::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $batches = $program->batches()
            ->with('mentor')
            ->withCount('enrollments')
            ->where('status', 'open')
            ->whereDate('enrollment_deadline', '>=', today())
            ->get()
            ->map(fn ($batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'start_date' => $batch->start_date->toDateString(),
                'end_date' => $batch->end_date->toDateString(),
                'enrollment_deadline' => $batch->enrollment_deadline->toDateString(),
                'seats_left' => max(0, $batch->max_students - $batch->enrollments_count),
                'mentor' => $batch->mentor?->name,
            ]);

        return response()->json(['data' => [
            ...$this->card($program),
            'description' => $program->description,
            'skills' => $program->skills,
            'outcomes' => $program->outcomes,
            'project_details' => $program->project_details,
            'prerequisites' => $program->prerequisites,
            'months' => $program->months()->orderBy('month_number')->get(['month_number', 'title', 'summary']),
            'modules' => $program->modules()->whereNull('batch_id')->orderBy('month_number')->orderBy('week_number')->get(['week_number', 'month_number', 'title', 'description']),
            'batches' => $batches,
        ]]);
    }

    public function contact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'max:20'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
            'consent' => ['accepted'],
        ]);

        ContactEnquiry::create([...$data, 'consent' => true, 'user_id' => $request->user()?->id]);

        return response()->json(['message' => 'Message received. The studio will reply by email.']);
    }

    public function settings()
    {
        return response()->json(['data' => $this->publicSettings()]);
    }

    public function verifyCertificate(Request $request, string $code)
    {
        $certificate = Certificate::with('user', 'program', 'enrollment')->where('certificate_code', $code)->first();

        return $this->verificationResponse($request, $certificate);
    }

    public function verifyCertificateToken(Request $request, string $token)
    {
        $certificate = null;
        if (preg_match('/^[a-f0-9]{64}$/', $token)) {
            $certificate = Certificate::with('user', 'program', 'enrollment')->where('verification_token', $token)->first();
        }

        return $this->verificationResponse($request, $certificate);
    }

    private function verificationResponse(Request $request, ?Certificate $certificate)
    {
        if (! $certificate) {
            return response()->json(['message' => 'Certificate not found.'], 404);
        }

        $certificate->verifications()->create([
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(),
        ]);

        $completed = $certificate->enrollment?->completion_approved_at ?? $certificate->end_date;

        return response()->json(['data' => [
            'certificate_id' => $certificate->certificate_code,
            'student_name' => $certificate->user->name,
            'program_name' => $certificate->program->title,
            'issue_date' => $certificate->issue_date->toDateString(),
            'completion_date' => $completed?->toDateString(),
            'duration' => $certificate->start_date->format('d F Y').' to '.$certificate->end_date->format('d F Y'),
            'internship_duration' => '3 months',
            'completion_status' => $certificate->revoked_at ? 'Revoked' : 'Completed',
            'signatory' => 'J.M. Vala, Director',
            'revoked' => (bool) $certificate->revoked_at,
            'revoked_at' => optional($certificate->revoked_at)?->toDateString(),
        ]]);
    }

    public function sitemap()
    {
        $base = rtrim((string) config('app.frontend_url'), '/');
        $urls = ['/', '/programs', '/about', '/contact', '/internship/vadodara', '/internship/ahmedabad', '/internship/surat', '/internship/rajkot', '/internship/anand'];
        foreach (InternshipProgram::where('is_active', true)->pluck('slug') as $slug) {
            $urls[] = '/programs/'.$slug;
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $path) {
            $xml .= '<url><loc>'.e($base.$path).'</loc></url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    private function stats(): array
    {
        return [
            'students' => User::where('role', 'student')->count(),
            'active_enrollments' => Enrollment::where('status', 'active')->count(),
            'programs' => InternshipProgram::where('is_active', true)->count(),
            'certificates' => Certificate::whereNull('revoked_at')->count(),
        ];
    }

    private function card(InternshipProgram $program): array
    {
        return [
            'id' => $program->id,
            'title' => $program->title,
            'slug' => $program->slug,
            'summary' => $program->summary,
            'fee' => $program->fee,
            'duration_weeks' => $program->duration_weeks,
            'duration_days' => $program->duration_days,
            'duration_label' => $program->durationLabel(),
            'delivery_mode' => $program->delivery_mode,
            'icon' => $program->icon,
            'is_active' => $program->is_active,
            'open_batches' => $program->batches()->where('status', 'open')->whereDate('enrollment_deadline', '>=', today())->count(),
        ];
    }

    private function publicSettings(): array
    {
        $keys = ['email', 'phone', 'address', 'whatsapp', 'hours', 'ga_measurement_id', 'meta_pixel_id'];
        $stored = Setting::whereIn('key', $keys)->pluck('value', 'key');

        return [
            'email' => $stored['email'] ?? 'info@techinclusive.com',
            'phone' => $stored['phone'] ?? '919974814949',
            'address' => $stored['address'] ?? '422, 4th Floor, B/H McDonald Complex, Orchid Plaza, Sama–Savli Road, Vadodara, Gujarat 390024',
            'whatsapp' => $stored['whatsapp'] ?? '919974814949',
            'hours' => $stored['hours'] ?? 'Mon–Sat, 10:00 AM – 7:00 PM IST',
            'ga_measurement_id' => $stored['ga_measurement_id'] ?? '',
            'meta_pixel_id' => $stored['meta_pixel_id'] ?? '',
        ];
    }
}
