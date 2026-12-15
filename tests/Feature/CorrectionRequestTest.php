<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchoolFixture;
use Tests\TestCase;

class CorrectionRequestTest extends TestCase
{
    use CreatesSchoolFixture;
    use RefreshDatabase;

    public function test_teacher_can_submit_a_valid_correction_request(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->actingAs($fixture['teacherA1'])
            ->post(route('teacher.corrections.store'), [
                'class_id' => $fixture['classA1']->id,
                'student_id' => $fixture['studentA1']->id,
                'attendance_date' => $fixture['attendanceA1']->attendance_date->toDateString(),
                'proposed_status' => AttendanceStatus::Present->value,
                'reason' => 'Student was present in morning assembly but marked absent.',
            ]);

        $response->assertRedirect(route('teacher.corrections.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('correction_requests', [
            'school_id' => $fixture['schoolA']->id,
            'attendance_id' => $fixture['attendanceA1']->id,
            'teacher_id' => $fixture['teacherA1']->id,
            'student_id' => $fixture['studentA1']->id,
            'current_status' => AttendanceStatus::Absent->value,
            'proposed_status' => AttendanceStatus::Present->value,
            'status' => CorrectionStatus::Pending->value,
        ]);
    }

    public function test_empty_correction_reason_is_rejected(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->actingAs($fixture['teacherA1'])
            ->from(route('teacher.corrections.create'))
            ->post(route('teacher.corrections.store'), [
                'class_id' => $fixture['classA1']->id,
                'student_id' => $fixture['studentA1']->id,
                'attendance_date' => $fixture['attendanceA1']->attendance_date->toDateString(),
                'proposed_status' => AttendanceStatus::Present->value,
                'reason' => '   ',
            ]);

        $response->assertRedirect(route('teacher.corrections.create'));
        $response->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('correction_requests', 0);
    }

    public function test_proposed_status_equal_to_current_status_is_rejected(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->actingAs($fixture['teacherA1'])
            ->from(route('teacher.corrections.create'))
            ->post(route('teacher.corrections.store'), [
                'class_id' => $fixture['classA1']->id,
                'student_id' => $fixture['studentA1']->id,
                'attendance_date' => $fixture['attendanceA1']->attendance_date->toDateString(),
                'proposed_status' => AttendanceStatus::Absent->value,
                'reason' => 'Same status should be rejected.',
            ]);

        $response->assertRedirect(route('teacher.corrections.create'));
        $response->assertSessionHasErrors('proposed_status');
        $this->assertDatabaseCount('correction_requests', 0);
    }

    public function test_missing_attendance_record_is_rejected(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->actingAs($fixture['teacherA1'])
            ->from(route('teacher.corrections.create'))
            ->post(route('teacher.corrections.store'), [
                'class_id' => $fixture['classA1']->id,
                'student_id' => $fixture['studentA1']->id,
                'attendance_date' => now()->subDays(30)->toDateString(),
                'proposed_status' => AttendanceStatus::Present->value,
                'reason' => 'No attendance record exists on this date.',
            ]);

        $response->assertRedirect(route('teacher.corrections.create'));
        $response->assertSessionHasErrors('attendance_date');
        $this->assertDatabaseCount('correction_requests', 0);
    }
}
