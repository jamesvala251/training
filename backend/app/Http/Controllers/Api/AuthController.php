<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MobileOtp;
use App\Models\User;
use App\Support\Account;
use App\Support\Hub;
use App\Support\SeedAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'mobile' => ['required', 'string', 'max:20'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'college_name' => ['required', 'string', 'max:190'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'degree' => ['required', 'string', 'max:40'],
            'branch' => ['required', 'string', 'max:120'],
            'semester' => ['required', 'string', 'max:40'],
            'graduation_year' => ['required', 'integer', 'min:2020', 'max:2040'],
            'preferred_program_id' => ['required', 'exists:internship_programs,id'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'consent' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'whatsapp' => $data['whatsapp'],
            'password' => $data['password'],
            'role' => 'student',
            'consent_accepted_at' => now(),
        ]);

        $user->studentProfile()->create([
            'college_name' => $data['college_name'],
            'city' => $data['city'],
            'state' => $data['state'],
            'degree' => $data['degree'],
            'branch' => $data['branch'],
            'semester' => $data['semester'],
            'graduation_year' => $data['graduation_year'],
            'preferred_program_id' => $data['preferred_program_id'],
        ]);

        $this->sendVerification($user);
        Hub::notify($user, 'registration', 'Welcome to Tech Inclusive', 'Your internship account is ready. Please verify your email, then apply for a program.');
        Hub::log($user->id, 'auth.register', $user);

        return response()->json([
            'token' => $user->createToken('spa')->plainTextToken,
            'user' => Account::user($user->fresh('studentProfile')),
            'message' => 'Account created. Check your email to verify it.',
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Those login details do not match.'], 422);
        }

        Hub::log($user->id, 'auth.login', $user);

        return response()->json([
            'token' => $user->createToken('spa')->plainTextToken,
            'user' => Account::user($user->load('studentProfile')),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => Account::user($request->user()->load('studentProfile'))]);
    }

    public function profile(Request $request)
    {
        return response()->json(['user' => Account::user($request->user()->load('studentProfile'))]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'string', 'max:20'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'college_name' => ['nullable', 'string', 'max:190'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'degree' => ['nullable', 'string', 'max:40'],
            'branch' => ['nullable', 'string', 'max:120'],
            'semester' => ['nullable', 'string', 'max:40'],
            'graduation_year' => ['nullable', 'integer'],
            'preferred_program_id' => ['nullable', 'exists:internship_programs,id'],
        ]);

        if ($user->mobile !== $data['mobile']) {
            $user->mobile_verified_at = null;
        }
        $user->fill(collect($data)->only(['name', 'mobile', 'whatsapp'])->all())->save();

        if ($user->role === 'student') {
            $user->studentProfile()->updateOrCreate(
                ['user_id' => $user->id],
                collect($data)->only(['college_name', 'city', 'state', 'degree', 'branch', 'semester', 'graduation_year', 'preferred_program_id'])->all()
            );
        }

        return response()->json(['user' => Account::user($user->fresh('studentProfile')), 'message' => 'Profile saved.']);
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $request->email)->first();
        if ($user) {
            $token = Password::broker()->createToken($user);
            $link = Hub::frontend('reset-password/'.$token.'?email='.urlencode($user->email));
            Hub::notify($user, 'password', 'Reset your password', "Use this link within 60 minutes to choose a new password: {$link}");
        }

        return response()->json(['message' => 'If that email is registered, a reset link is on its way.']);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], 422);
        }

        return response()->json(['message' => 'Password updated. You can log in now.']);
    }

    public function resendEmail(Request $request)
    {
        $user = $request->user();
        if ($user->email_verified_at) {
            return response()->json(['message' => 'Email is already verified.']);
        }
        $this->sendVerification($user);

        return response()->json(['message' => 'Verification email sent.']);
    }

    public function verifyEmail(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        $expires = (int) $request->query('expires');
        $signature = (string) $request->query('signature');
        $expected = hash_hmac('sha256', $id.'|'.$expires.'|'.sha1($user->email), (string) config('app.key'));

        if ($expires < now()->timestamp || ! hash_equals($expected, $signature) || ! hash_equals(sha1($user->email), $hash)) {
            return response()->json(['message' => 'This verification link is invalid or expired.'], 422);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
            Hub::log($user->id, 'auth.email_verified', $user);
        }

        return response()->json(['message' => 'Email verified.']);
    }

    public function sendOtp(Request $request)
    {
        $user = $request->user();
        $code = (string) random_int(100000, 999999);
        MobileOtp::updateOrCreate(
            ['user_id' => $user->id],
            ['code' => Hash::make($code), 'expires_at' => now()->addMinutes(10)]
        );
        Hub::notify($user, 'otp', 'Mobile verification code', "Your Tech Inclusive verification code is {$code}. It expires in 10 minutes.");

        $payload = ['message' => 'A verification code was sent to your email. Connect an SMS gateway when you want it on the phone as well.'];
        if (app()->environment('local')) {
            $payload['debug_otp'] = $code;
        }

        return response()->json($payload);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate(['otp' => ['required', 'digits:6']]);
        $user = $request->user();
        $otp = MobileOtp::where('user_id', $user->id)->first();
        if (! $otp || $otp->expires_at->isPast() || ! Hash::check($data['otp'], $otp->code)) {
            return response()->json(['message' => 'That code is not valid.'], 422);
        }
        $user->forceFill(['mobile_verified_at' => now()])->save();
        $otp->delete();

        return response()->json([
            'message' => 'Mobile number verified.',
            'user' => Account::user($user->fresh('studentProfile')),
        ]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->mixedCase()->numbers()],
        ]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'The current password is not correct.', 'errors' => ['current_password' => ['The current password is not correct.']]], 422);
        }
        if (SeedAccounts::isForbidden($data['password']) || hash_equals($data['current_password'], $data['password'])) {
            return response()->json(['message' => 'Choose a password that is not a known default and is different from the current one.', 'errors' => ['password' => ['Choose a different password that is not a known default.']]], 422);
        }

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();
        Hub::log($user->id, 'auth.password_changed', $user);

        return response()->json([
            'message' => 'Password updated.',
            'user' => Account::user($user->fresh('studentProfile')),
        ]);
    }

    private function sendVerification(User $user): void
    {
        $expires = now()->addDay()->timestamp;
        $hash = sha1($user->email);
        $signature = hash_hmac('sha256', $user->id.'|'.$expires.'|'.$hash, (string) config('app.key'));
        $link = Hub::frontend("email/verify/{$user->id}/{$hash}?expires={$expires}&signature={$signature}");
        Hub::notify($user, 'email', 'Verify your email', "Confirm your Tech Inclusive account: {$link}");
    }
}
