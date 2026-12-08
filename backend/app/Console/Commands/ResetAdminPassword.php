<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SeedAccounts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetAdminPassword extends Command
{
    protected $signature = 'hub:admin-password {email : Administrator email} {--password= : New password. Defaults to the ADMIN_PASSWORD environment variable.}';

    protected $description = 'Set a new password for an administrator without printing it';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $password = (string) ($this->option('password') ?: getenv('ADMIN_PASSWORD') ?: '');
        $user = User::where('email', $email)->where('role', 'admin')->first();

        if (! $user) {
            $this->error('No administrator account uses that email.');

            return self::FAILURE;
        }

        if (SeedAccounts::isForbidden($password) || strlen($password) < 12) {
            $this->error('Choose a password of at least 12 characters that is not a known default.');

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => false,
        ])->save();

        $this->info('Administrator password updated for '.$email.'.');

        return self::SUCCESS;
    }
}
