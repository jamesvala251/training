<?php

namespace App\Support;

use App\Models\User;

class Account
{
    public static function user(User $user): array
    {
        $profile = $user->studentProfile;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'mobile' => $user->mobile,
            'whatsapp' => $user->whatsapp,
            'email_verified' => (bool) $user->email_verified_at,
            'mobile_verified' => (bool) $user->mobile_verified_at,
            'must_change_password' => (bool) $user->must_change_password,
            'college_name' => $profile->college_name ?? null,
            'city' => $profile->city ?? null,
            'state' => $profile->state ?? null,
            'degree' => $profile->degree ?? null,
            'branch' => $profile->branch ?? null,
            'semester' => $profile->semester ?? null,
            'graduation_year' => $profile->graduation_year ?? null,
            'preferred_program_id' => $profile->preferred_program_id ?? null,
        ];
    }
}
