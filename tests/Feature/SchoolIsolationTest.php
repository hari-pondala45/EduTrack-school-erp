<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchoolFixture;
use Tests\TestCase;

class SchoolIsolationTest extends TestCase
{
    use CreatesSchoolFixture;
    use RefreshDatabase;

    public function test_school_a_teacher_cannot_access_school_b_attendance_data(): void
    {
        $fixture = $this->seedSchoolFixture();

        $this->actingAs($fixture['teacherA1'])
            ->get(route('teacher.attendance.index'))
            ->assertOk()
            ->assertSee($fixture['studentA1']->name)
            ->assertDontSee($fixture['studentB1']->name);

        $this->actingAs($fixture['teacherA1'])
            ->get(route('teacher.attendance.index', ['class_id' => $fixture['classB1']->id]))
            ->assertForbidden();

        $this->actingAs($fixture['teacherA1'])
            ->getJson(route('teacher.attendance.lookup', ['class_id' => $fixture['classB1']->id]))
            ->assertForbidden();
    }

    public function test_school_a_teacher_cannot_submit_correction_for_school_b_student(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->actingAs($fixture['teacherA1'])
            ->post(route('teacher.corrections.store'), [
                'class_id' => $fixture['classB1']->id,
                'student_id' => $fixture['studentB1']->id,
                'attendance_date' => $fixture['attendanceB1']->attendance_date->toDateString(),
                'proposed_status' => AttendanceStatus::Present->value,
                'reason' => 'Cross school attempt should fail.',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('correction_requests', 0);
    }

    public function test_school_b_principal_cannot_access_school_a_requests_or_audit_logs(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestA = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);

        $this->actingAs($fixture['principalB'])
            ->get(route('principal.requests.index'))
            ->assertOk()
            ->assertDontSee($fixture['studentA1']->name);

        $this->actingAs($fixture['principalB'])
            ->get(route('principal.requests.show', $requestA))
            ->assertForbidden();

        $this->actingAs($fixture['principalB'])
            ->post(route('principal.requests.approve', $requestA), [])
            ->assertForbidden();

        $this->actingAs($fixture['principalB'])
            ->post(route('principal.requests.reject', $requestA), [
                'decision_reason' => 'Cross school reject attempt',
            ])
            ->assertForbidden();
    }
}
