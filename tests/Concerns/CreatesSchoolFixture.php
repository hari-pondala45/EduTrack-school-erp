<?php

namespace Tests\Concerns;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

trait CreatesSchoolFixture
{
    /**
     * @return array{
     *     schoolA: School,
     *     schoolB: School,
     *     principalA: User,
     *     principalB: User,
     *     teacherA1: User,
     *     teacherA2: User,
     *     teacherB1: User,
     *     classA1: SchoolClass,
     *     classA2: SchoolClass,
     *     classB1: SchoolClass,
     *     studentA1: Student,
     *     studentA2: Student,
     *     studentB1: Student,
     *     attendanceA1: Attendance,
     *     attendanceA2: Attendance,
     *     attendanceB1: Attendance
     * }
     */
    protected function seedSchoolFixture(): array
    {
        $password = Hash::make('Password@123');

        $schoolA = School::create(['name' => 'Sunrise Public School', 'code' => 'SPS', 'city' => 'Bengaluru']);
        $schoolB = School::create(['name' => 'Green Valley High School', 'code' => 'GVHS', 'city' => 'Hyderabad']);

        $classA1 = SchoolClass::create(['school_id' => $schoolA->id, 'name' => 'Grade 10 - Section A', 'academic_year' => '2026-2027']);
        $classA2 = SchoolClass::create(['school_id' => $schoolA->id, 'name' => 'Grade 10 - Section B', 'academic_year' => '2026-2027']);
        $classB1 = SchoolClass::create(['school_id' => $schoolB->id, 'name' => 'Grade 9 - Section A', 'academic_year' => '2026-2027']);

        $principalA = User::create([
            'school_id' => $schoolA->id,
            'name' => 'Principal Sunrise',
            'email' => 'principal.sunrise@edutrack.test',
            'password' => $password,
            'role' => UserRole::Principal,
        ]);

        $principalB = User::create([
            'school_id' => $schoolB->id,
            'name' => 'Principal Green Valley',
            'email' => 'principal.greenvalley@edutrack.test',
            'password' => $password,
            'role' => UserRole::Principal,
        ]);

        $teacherA1 = User::create([
            'school_id' => $schoolA->id,
            'name' => 'Teacher Sunrise A',
            'email' => 'teacher.sunrise@edutrack.test',
            'password' => $password,
            'role' => UserRole::Teacher,
        ]);

        $teacherA2 = User::create([
            'school_id' => $schoolA->id,
            'name' => 'Teacher Sunrise B',
            'email' => 'teacher2.sunrise@edutrack.test',
            'password' => $password,
            'role' => UserRole::Teacher,
        ]);

        $teacherB1 = User::create([
            'school_id' => $schoolB->id,
            'name' => 'Teacher Green Valley A',
            'email' => 'teacher.greenvalley@edutrack.test',
            'password' => $password,
            'role' => UserRole::Teacher,
        ]);

        $teacherA1->assignedClasses()->attach($classA1->id, ['school_id' => $schoolA->id]);
        $teacherA2->assignedClasses()->attach($classA2->id, ['school_id' => $schoolA->id]);
        $teacherB1->assignedClasses()->attach($classB1->id, ['school_id' => $schoolB->id]);

        $studentA1 = Student::create([
            'school_id' => $schoolA->id,
            'class_id' => $classA1->id,
            'admission_number' => 'SPS-10A-001',
            'name' => 'Ravi Kumar',
        ]);

        $studentA2 = Student::create([
            'school_id' => $schoolA->id,
            'class_id' => $classA2->id,
            'admission_number' => 'SPS-10B-001',
            'name' => 'Nisha Rao',
        ]);

        $studentB1 = Student::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB1->id,
            'admission_number' => 'GVHS-9A-001',
            'name' => 'Karthik Chowdary',
        ]);

        $date = now()->subDay()->toDateString();

        $attendanceA1 = Attendance::create([
            'school_id' => $schoolA->id,
            'class_id' => $classA1->id,
            'student_id' => $studentA1->id,
            'attendance_date' => $date,
            'status' => AttendanceStatus::Absent,
        ]);

        $attendanceA2 = Attendance::create([
            'school_id' => $schoolA->id,
            'class_id' => $classA2->id,
            'student_id' => $studentA2->id,
            'attendance_date' => $date,
            'status' => AttendanceStatus::Absent,
        ]);

        $attendanceB1 = Attendance::create([
            'school_id' => $schoolB->id,
            'class_id' => $classB1->id,
            'student_id' => $studentB1->id,
            'attendance_date' => $date,
            'status' => AttendanceStatus::Absent,
        ]);

        return compact(
            'schoolA',
            'schoolB',
            'principalA',
            'principalB',
            'teacherA1',
            'teacherA2',
            'teacherB1',
            'classA1',
            'classA2',
            'classB1',
            'studentA1',
            'studentA2',
            'studentB1',
            'attendanceA1',
            'attendanceA2',
            'attendanceB1'
        );
    }

    protected function createPendingRequest(
        User $teacher,
        Attendance $attendance,
        AttendanceStatus $proposed = AttendanceStatus::Present,
        string $reason = 'Student was present in class during roll call.',
    ): CorrectionRequest {
        return CorrectionRequest::create([
            'school_id' => $attendance->school_id,
            'attendance_id' => $attendance->id,
            'teacher_id' => $teacher->id,
            'student_id' => $attendance->student_id,
            'class_id' => $attendance->class_id,
            'current_status' => $attendance->status,
            'proposed_status' => $proposed,
            'reason' => $reason,
            'status' => CorrectionStatus::Pending,
            'requested_at' => now(),
        ]);
    }
}
