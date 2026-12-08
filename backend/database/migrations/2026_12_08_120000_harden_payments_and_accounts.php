<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('paid_enrollment_guard')->nullable()->unique();
        });

        DB::table('users')->whereIn('email', \App\Support\SeedAccounts::emails())->update([
            'must_change_password' => true,
        ]);

        DB::table('payments')->where('status', 'paid')->update([
            'paid_enrollment_guard' => DB::raw('enrollment_id'),
        ]);

        if (app()->bound(\App\Services\CertificateService::class) || class_exists(\App\Services\CertificateService::class)) {
            app(\App\Services\CertificateService::class)->relocatePublicFiles();
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['paid_enrollment_guard']);
            $table->dropColumn('paid_enrollment_guard');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
