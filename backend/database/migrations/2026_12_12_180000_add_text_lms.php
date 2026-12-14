<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_programs', function (Blueprint $table) {
            $table->boolean('require_lessons')->default(true)->after('is_active');
            $table->boolean('require_assessments')->default(true)->after('require_lessons');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->text('objective')->nullable()->after('title');
            $table->text('requirements')->nullable()->after('instructions');
            $table->text('expected_output')->nullable()->after('requirements');
            $table->text('submission_guidelines')->nullable()->after('expected_output');
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->string('live_url')->nullable()->after('github_url');
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('weekly_modules')->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('title');
            $table->text('introduction');
            $table->json('objectives');
            $table->longText('body');
            $table->text('summary');
            $table->json('checks')->nullable();
            $table->boolean('published')->default(true);
            $table->unsignedSmallInteger('reading_minutes')->default(12);
            $table->timestamps();
            $table->unique(['module_id', 'position']);
        });

        Schema::create('lesson_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::create('reading_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('percent')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->unsignedTinyInteger('month_number');
            $table->string('title');
            $table->unsignedTinyInteger('passing_percent')->default(60);
            $table->boolean('published')->default(true);
            $table->timestamps();
            $table->unique(['program_id', 'month_number']);
        });

        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('type');
            $table->text('prompt');
            $table->json('options')->nullable();
            $table->text('answer');
            $table->text('explanation')->nullable();
            $table->unsignedTinyInteger('marks')->default(1);
            $table->timestamps();
        });

        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('score');
            $table->unsignedSmallInteger('max_score');
            $table->unsignedTinyInteger('percent');
            $table->boolean('passed');
            $table->json('answers');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'assessment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_attempts');
        Schema::dropIfExists('assessment_questions');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('reading_progress');
        Schema::dropIfExists('lesson_completions');
        Schema::dropIfExists('lessons');
        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->dropColumn('live_url');
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['objective', 'requirements', 'expected_output', 'submission_guidelines']);
        });
        Schema::table('internship_programs', function (Blueprint $table) {
            $table->dropColumn(['require_lessons', 'require_assessments']);
        });
    }
};
