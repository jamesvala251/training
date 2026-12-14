<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\HubNotification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class Hub
{
    public static function log(?int $userId, string $action, ?object $subject = null, array $meta = []): void
    {
        ActivityLog::create([
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject->id ?? null,
            'meta' => $meta ?: null,
            'ip' => request()->ip(),
        ]);
    }

    public static function notify(User $user, string $type, string $title, string $body): void
    {
        HubNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
        ]);

        try {
            Mail::raw($body, function ($message) use ($user, $title) {
                $message->to($user->email)->subject($title);
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function frontend(string $path = ''): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/'.ltrim($path, '/');
    }

    public static function certificateVerifyUrl(string $token): string
    {
        $base = rtrim((string) config('app.certificate_public_url'), '/');

        return $base.'/verify/'.$token;
    }
}
