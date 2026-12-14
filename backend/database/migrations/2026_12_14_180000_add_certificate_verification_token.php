<?php

use App\Models\Certificate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('verification_token', 64)->nullable()->unique()->after('certificate_code');
        });

        Certificate::query()->whereNull('verification_token')->orderBy('id')->each(function (Certificate $certificate) {
            do {
                $token = bin2hex(random_bytes(32));
            } while (Certificate::where('verification_token', $token)->exists());
            $certificate->update(['verification_token' => $token]);
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique(['verification_token']);
            $table->dropColumn('verification_token');
        });
    }
};
