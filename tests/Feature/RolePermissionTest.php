<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchoolFixture;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use CreatesSchoolFixture;
    use RefreshDatabase;

    public function test_teacher_can_view_assigned_class_attendance(): void
    {
        $fixture = $this->seedSchoolFixture();

        $this->actingAs($fixture['teacherA1'])
            ->get(route('teacher.attendance.index'))
            ->assertOk()
            ->assertSee($fixture['studentA1']->name)
            ->assertDontSee($fixture['studentA2']->name);
    }

    public function test_teacher_cannot_view_or_submit_correction_for_unassigned_class(): void
    {
        $fixture = $this->seedSchoolFixture();

        $this->actingAs($fixture['teacherA1'])
            ->get(route('teacher.attendance.index', ['class_id' => $fixture['classA2']->id]))
            ->assertForbidden();

        $this->actingAs($fixture['teacherA1'])
            ->get(route('teacher.corrections.create', ['attendance_id' => $fixture['attendanceA2']->id]))
            ->assertForbidden();

        $this->actingAs($fixture['teacherA1'])
            ->post(route('teacher.corrections.store'), [
                'class_id' => $fixture['classA2']->id,
                'student_id' => $fixture['studentA2']->id,
                'attendance_date' => $fixture['attendanceA2']->attendance_date->toDateString(),
                'proposed_status' => AttendanceStatus::Present->value,
                'reason' => 'Attempting correction for unassigned Section B.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('correction_requests', 0);
    }

    public function test_teacher_cannot_approve_or_reject_correction_requests(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestA = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);

        $this->actingAs($fixture['teacherA1'])
            ->get(route('principal.dashboard'))
            ->assertForbidden();

        $this->actingAs($fixture['teacherA1'])
            ->post(route('principal.requests.approve', $requestA))
            ->assertForbidden();

        $this->actingAs($fixture['teacherA1'])
            ->post(route('principal.requests.reject', $requestA), [
                'decision_reason' => 'Teacher cannot reject',
            ])
            ->assertForbidden();
    }

    public function test_principal_cannot_access_teacher_submission_routes(): void
    {
        $fixture = $this->seedSchoolFixture();

        $this->actingAs($fixture['principalA'])
            ->get(route('teacher.corrections.create'))
            ->assertForbidden();

        $this->actingAs($fixture['principalA'])
            ->post(route('teacher.corrections.store'), [
                'class_id' => $fixture['classA1']->id,
                'student_id' => $fixture['studentA1']->id,
                'attendance_date' => $fixture['attendanceA1']->attendance_date->toDateString(),
                'proposed_status' => AttendanceStatus::Present->value,
                'reason' => 'Principal should not submit teacher corrections.',
            ])
            ->assertForbidden();
    }
}
