<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_programs', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_days')->default(90)->after('duration_weeks');
            $table->string('delivery_mode')->default('Virtual / Online')->after('duration_days');
        });

        Schema::table('internship_batches', function (Blueprint $table) {
            $table->unsignedBigInteger('mentor_id')->nullable()->change();
        });

        Schema::table('weekly_modules', function (Blueprint $table) {
            $table->unsignedTinyInteger('month_number')->nullable()->after('week_number');
            $table->index(['program_id', 'month_number']);
        });

        Schema::create('program_months', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->unsignedTinyInteger('month_number');
            $table->string('title');
            $table->text('summary');
            $table->timestamps();
            $table->unique(['program_id', 'month_number']);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('batch_id')->nullable()->change();
            $table->unsignedTinyInteger('month_number')->nullable()->after('week_number');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->timestamp('early_completion_authorized_at')->nullable()->after('recommendation_note');
            $table->text('early_completion_reason')->nullable()->after('early_completion_authorized_at');
            $table->timestamp('completion_approved_at')->nullable()->after('early_completion_reason');
            $table->foreignId('completion_approved_by')->nullable()->after('completion_approved_at')->constrained('users')->nullOnDelete();
        });

        Schema::create('offer_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained('internship_programs')->cascadeOnDelete();
            $table->string('reference_no')->unique();
            $table->date('issue_date');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('fee', 10, 2);
            $table->string('file_path')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reissue_reason')->nullable();
            $table->foreignId('supersedes_id')->nullable()->constrained('offer_letters')->nullOnDelete();
            $table->timestamp('superseded_at')->nullable();
            $table->unsignedBigInteger('current_enrollment_guard')->nullable()->unique();
            $table->timestamps();
            $table->index(['enrollment_id', 'superseded_at']);
        });

        Schema::table('project_submissions', function (Blueprint $table) {
            $table->string('technology_stack')->nullable()->after('demo_url');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('reissued_from_id')->nullable()->after('revoked_by')->constrained('certificates')->nullOnDelete();
            $table->text('reissue_reason')->nullable()->after('reissued_from_id');
        });

        Schema::create('completion_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approved_by')->constrained('users')->cascadeOnDelete();
            $table->string('decision');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['enrollment_id', 'decision']);
        });

        DB::table('internship_programs')->where('duration_weeks', 4)->update([
            'duration_weeks' => 12,
            'duration_days' => 90,
            'delivery_mode' => 'Virtual / Online',
        ]);

        DB::table('weekly_modules')->whereNull('month_number')->where('week_number', 1)->update(['month_number' => 1]);
        DB::table('weekly_modules')->whereNull('month_number')->where('week_number', 2)->update(['month_number' => 2]);
        DB::table('weekly_modules')->whereNull('month_number')->whereIn('week_number', [3, 4])->update(['month_number' => 3]);

        $months = [
            1 => ['Month 1 · Fundamentals', 'Introduction, learning materials, practical exercises and the first assignments.'],
            2 => ['Month 2 · Practical implementation', 'Advanced concepts, hands-on exercises, technical assignments and a mini project.'],
            3 => ['Month 3 · Final project', 'Project requirements, development, documentation and final submission.'],
        ];
        $now = now();
        foreach (DB::table('internship_programs')->pluck('id') as $programId) {
            foreach ($months as $number => [$title, $summary]) {
                DB::table('program_months')->insert([
                    'program_id' => $programId,
                    'month_number' => $number,
                    'title' => $title,
                    'summary' => $summary,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $hasProgramAssignment = DB::table('assignments')->where('program_id', $programId)->whereNull('batch_id')->exists();
            if (! $hasProgramAssignment) {
                DB::table('assignments')->insert([
                    'program_id' => $programId,
                    'batch_id' => null,
                    'week_number' => 4,
                    'month_number' => 1,
                    'title' => 'Month 1 practical assignment',
                    'description' => 'Complete the fundamentals exercise for this internship and describe what you built.',
                    'instructions' => 'Upload a PDF or ZIP, or paste a GitHub repository URL, and explain the work.',
                    'attachment' => null,
                    'deadline' => now()->addDays(30)->toDateString(),
                    'total_marks' => 20,
                    'criteria' => 'The submission answers the brief and the write-up matches the files or repository.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $faq = [
            'How long is an internship?' => 'Each program runs for three months (about 90 days) unless an admin changes that program’s duration. Your offer letter records the start and end dates that apply to you.',
            'When is the certificate issued?' => 'After your payment is verified, you finish the required modules, your assignments and final project are approved, and the program duration is complete. Paying the fee issues an offer letter, not a completion certificate.',
            'What does the fee cover?' => 'The published program fee covers the self-paced virtual internship, learning activities, project work and, if you complete the requirements, the completion certificate. The default fee is ₹2,999 until an admin changes it. It is not a job offer.',
        ];
        foreach ($faq as $question => $answer) {
            DB::table('faqs')->where('question', $question)->update(['answer' => $answer]);
        }

        $descriptions = DB::table('internship_programs')->where('description', 'like', '%mentor evaluation%')->get(['id', 'description']);
        foreach ($descriptions as $program) {
            DB::table('internship_programs')->where('id', $program->id)->update([
                'description' => str_replace(
                    'The four weeks move from setup, to a marked exercise, to the project, to mentor evaluation.',
                    'The three months move from fundamentals, to practical implementation, to a final project.',
                    $program->description
                ),
            ]);
        }

        foreach ([
            'signatory_name' => 'Authorized signatory',
            'signatory_title' => 'Tech Inclusive',
            'admin_evaluation' => '1',
        ] as $key => $value) {
            $exists = DB::table('settings')->where('key', $key)->exists();
            if (! $exists) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('completion_approvals');

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reissued_from_id');
            $table->dropColumn('reissue_reason');
        });

        Schema::table('project_submissions', function (Blueprint $table) {
            $table->dropColumn('technology_stack');
        });

        Schema::dropIfExists('offer_letters');

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completion_approved_by');
            $table->dropColumn(['early_completion_authorized_at', 'early_completion_reason', 'completion_approved_at']);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('month_number');
        });

        Schema::dropIfExists('program_months');

        Schema::table('weekly_modules', function (Blueprint $table) {
            $table->dropIndex(['program_id', 'month_number']);
            $table->dropColumn('month_number');
        });

        Schema::table('internship_programs', function (Blueprint $table) {
            $table->dropColumn(['duration_days', 'delivery_mode']);
        });
    }
};
