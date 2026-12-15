<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $today = CarbonImmutable::today();
        $dates = [
            $today->subDays(4)->toDateString(),
            $today->subDays(3)->toDateString(),
            $today->subDays(2)->toDateString(),
            $today->subDays(1)->toDateString(),
            $today->toDateString(),
        ];

        $students = Student::orderBy('id')->get();

        foreach ($students as $index => $student) {
            foreach ($dates as $dayOffset => $date) {
                $pattern = ($index + $dayOffset) % 7;

                $status = match (true) {
                    $pattern === 1 => AttendanceStatus::Absent,
                    $pattern === 4 => AttendanceStatus::Late,
                    default => AttendanceStatus::Present,
                };

                // Ensure Ravi Kumar (SPS-10A-001) has an Absent entry yesterday & today for realistic demo
                if ($student->admission_number === 'SPS-10A-001' && $dayOffset === 3) {
                    $status = AttendanceStatus::Absent;
                }

                Attendance::updateOrCreate(
                    [
                        'school_id' => $student->school_id,
                        'student_id' => $student->id,
                        'attendance_date' => $date,
                    ],
                    [
                        'class_id' => $student->class_id,
                        'status' => $status,
                    ]
                );
            }
        }
    }
}
