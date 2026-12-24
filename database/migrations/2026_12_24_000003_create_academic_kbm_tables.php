<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30)->nullable();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'name']);
            $table->index(['school_id', 'is_active']);
        });

        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 = Senin .. 7 = Minggu
            $table->time('start_time');
            $table->time('end_time');
            $table->string('room', 60)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'academic_year_id', 'school_class_id'], 'idx_sched_school_year_class');
            $table->index(['school_id', 'day_of_week', 'start_time'], 'idx_sched_school_day_time');
        });

        Schema::create('teaching_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->date('journal_date');
            $table->string('topic', 200);
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('present_count')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'journal_date'], 'idx_journal_school_date');
        });

        Schema::create('student_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('assessment_type', 20); // UH, UTS, UAS, Tugas
            $table->decimal('score', 5, 2);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['school_id', 'academic_year_id', 'school_class_id', 'subject_id', 'student_id', 'assessment_type'],
                'uniq_student_grade_entry',
            );
            $table->index(['school_id', 'academic_year_id', 'student_id'], 'idx_grade_school_year_student');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_grades');
        Schema::dropIfExists('teaching_journals');
        Schema::dropIfExists('class_schedules');
        Schema::dropIfExists('subjects');
    }
};
