<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['Present', 'Absent', 'Late']);
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'attendance_date'], 'attendance_school_student_date_unique');
            $table->index(['school_id', 'class_id', 'attendance_date'], 'attendance_school_class_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance');
    }
};
