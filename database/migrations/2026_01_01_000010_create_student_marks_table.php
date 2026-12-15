<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_marks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->string('subject', 80);
            $table->string('exam_term', 50)->default('Mid-Term 2026');
            $table->unsignedSmallInteger('marks_obtained');
            $table->unsignedSmallInteger('max_marks')->default(100);
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'subject', 'exam_term'], 'student_marks_unique');
            $table->index(['school_id', 'class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_marks');
    }
};
