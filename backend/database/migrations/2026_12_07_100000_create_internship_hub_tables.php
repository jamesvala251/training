<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student')->index();
            $table->string('mobile', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->timestamp('mobile_verified_at')->nullable();
            $table->timestamp('consent_accepted_at')->nullable();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('internship_programs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary');
            $table->text('description');
            $table->unsignedTinyInteger('duration_weeks')->default(4);
            $table->json('skills');
            $table->json('outcomes');
            $table->text('project_details');
            $table->string('prerequisites');
            $table->decimal('fee', 10, 2)->default(2999);
            $table->string('icon')->default('bi-code-slash');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('college_name');
            $table->string('city');
            $table->string('state');
            $table->string('degree');
            $table->string('branch');
            $table->string('semester');
            $table->unsignedSmallInteger('graduation_year');
            $table->foreignId('preferred_program_id')->nullable()->constrained('internship_programs')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mentor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('designation')->nullable();
            $table->string('expertise')->nullable();
            $table->text('bio')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('internship_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('enrollment_deadline');
            $table->unsignedInteger('max_students')->default(30);
            $table->string('status')->default('open')->index();
            $table->timestamps();
        });

        Schema::create('weekly_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('internship_batches')->cascadeOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->string('title');
            $table->text('description');
            $table->timestamps();
            $table->index(['program_id', 'week_number']);
        });

        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('weekly_modules')->cascadeOnDelete();
            $table->string('title');
            $table->string('type');
            $table->string('file_path')->nullable();
            $table->string('external_url')->nullable();
            $table->boolean('downloadable')->default(true);
            $table->timestamps();
        });

        Schema::create('module_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('weekly_modules')->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->unique(['user_id', 'module_id']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('internship_batches')->nullOnDelete();
            $table->string('status')->default('pending_payment')->index();
            $table->string('payment_status')->default('unpaid')->index();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamp('recommended_at')->nullable();
            $table->text('recommendation_note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'batch_id']);
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('internship_batches')->cascadeOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->string('title');
            $table->text('description');
            $table->text('instructions');
            $table->string('attachment')->nullable();
            $table->date('deadline');
            $table->unsignedSmallInteger('total_marks');
            $table->text('criteria');
            $table->timestamps();
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->string('github_url')->nullable();
            $table->text('description');
            $table->string('status')->default('submitted')->index();
            $table->unsignedSmallInteger('marks')->nullable();
            $table->text('feedback')->nullable();
            $table->boolean('allow_resubmit')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'user_id']);
        });

        Schema::create('project_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('github_url');
            $table->string('demo_url')->nullable();
            $table->json('screenshots')->nullable();
            $table->string('report_path')->nullable();
            $table->string('presentation_path')->nullable();
            $table->string('status')->default('submitted')->index();
            $table->unsignedSmallInteger('marks')->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mentor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedSmallInteger('marks')->nullable();
            $table->text('comments');
            $table->string('decision');
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type');
            $table->decimal('value', 10, 2);
            $table->foreignId('program_id')->nullable()->constrained('internship_programs')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('fee', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('razorpay_order_id')->unique();
            $table->string('razorpay_payment_id')->nullable()->index();
            $table->string('razorpay_signature')->nullable();
            $table->string('status')->default('created')->index();
            $table->string('receipt_no')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->string('certificate_code')->unique();
            $table->date('issue_date');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('file_path')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revoke_reason')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('certificate_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificate_id')->constrained()->cascadeOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('title');
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('subject');
            $table->text('message');
            $table->string('status')->default('open')->index();
            $table->boolean('consent')->default(false);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->string('program')->nullable();
            $table->text('content');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('mobile_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_otps');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('contact_enquiries');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('certificate_verifications');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('project_submissions');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('module_completions');
        Schema::dropIfExists('learning_materials');
        Schema::dropIfExists('weekly_modules');
        Schema::dropIfExists('internship_batches');
        Schema::dropIfExists('mentor_profiles');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('internship_programs');
        Schema::dropIfExists('roles');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'mobile', 'whatsapp', 'mobile_verified_at', 'consent_accepted_at']);
        });
    }
};
