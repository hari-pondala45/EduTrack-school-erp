<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\StudentMark;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchoolFixture;
use Tests\TestCase;

class DailyAttendanceAndAiTest extends TestCase
{
    use CreatesSchoolFixture;
    use RefreshDatabase;

    public function test_teacher_can_mark_daily_attendance_for_assigned_class_only(): void
    {
        $fixture = $this->seedSchoolFixture();
        $newDate = now()->toDateString();

        $response = $this->actingAs($fixture['teacherA1'])
            ->post(route('teacher.attendance.storeDaily'), [
                'class_id' => $fixture['classA1']->id,
                'attendance_date' => $newDate,
                'statuses' => [
                    $fixture['studentA1']->id => AttendanceStatus::Present->value,
                ],
            ]);

        $response->assertRedirect(route('teacher.attendance.index', [
            'class_id' => $fixture['classA1']->id,
            'attendance_date' => $newDate,
        ]));

        $this->assertDatabaseHas('attendance', [
            'school_id' => $fixture['schoolA']->id,
            'class_id' => $fixture['classA1']->id,
            'student_id' => $fixture['studentA1']->id,
            'status' => AttendanceStatus::Present->value,
        ]);

        // Unassigned class in same school is blocked (403)
        $this->actingAs($fixture['teacherA1'])
            ->post(route('teacher.attendance.storeDaily'), [
                'class_id' => $fixture['classA2']->id,
                'attendance_date' => $newDate,
                'statuses' => [
                    $fixture['studentA2']->id => AttendanceStatus::Present->value,
                ],
            ])
            ->assertForbidden();
    }

    public function test_daily_attendance_cannot_overwrite_existing_attendance_record(): void
    {
        $fixture = $this->seedSchoolFixture();
        $existingDate = $fixture['attendanceA1']->attendance_date->toDateString();

        $this->actingAs($fixture['teacherA1'])
            ->post(route('teacher.attendance.storeDaily'), [
                'class_id' => $fixture['classA1']->id,
                'attendance_date' => $existingDate,
                'statuses' => [
                    $fixture['studentA1']->id => AttendanceStatus::Present->value,
                ],
            ]);

        $fixture['attendanceA1']->refresh();
        $this->assertSame(AttendanceStatus::Absent, $fixture['attendanceA1']->status);
    }

    public function test_modifying_existing_tick_on_mark_sheet_with_reason_queues_principal_approval(): void
    {
        $fixture = $this->seedSchoolFixture();
        $existingDate = $fixture['attendanceA1']->attendance_date->toDateString();

        $this->actingAs($fixture['teacherA1'])
            ->post(route('teacher.attendance.storeDaily'), [
                'class_id' => $fixture['classA1']->id,
                'attendance_date' => $existingDate,
                'statuses' => [
                    $fixture['studentA1']->id => AttendanceStatus::Present->value,
                ],
                'reasons' => [
                    $fixture['studentA1']->id => 'Updated on attendance sheet: student arrived on time.',
                ],
            ])
            ->assertRedirect(route('teacher.corrections.index'));

        $this->assertDatabaseHas('correction_requests', [
            'school_id' => $fixture['schoolA']->id,
            'attendance_id' => $fixture['attendanceA1']->id,
            'current_status' => AttendanceStatus::Absent->value,
            'proposed_status' => AttendanceStatus::Present->value,
        ]);

        // Principal immediately sees it in the Approval Queue
        $this->actingAs($fixture['principalA'])
            ->get(route('principal.requests.index'))
            ->assertOk()
            ->assertSee($fixture['studentA1']->name);
    }

    public function test_principal_can_view_daily_attendance_and_filter_absent_students_within_school(): void
    {
        $fixture = $this->seedSchoolFixture();
        $date = $fixture['attendanceA1']->attendance_date->toDateString();

        $this->actingAs($fixture['principalA'])
            ->get(route('principal.attendance.index', [
                'attendance_date' => $date,
                'status' => AttendanceStatus::Absent->value,
            ]))
            ->assertOk()
            ->assertSee($fixture['studentA1']->name)
            ->assertDontSee($fixture['studentB1']->name);

        $this->actingAs($fixture['principalB'])
            ->get(route('principal.attendance.index', [
                'class_id' => $fixture['classA1']->id,
            ]))
            ->assertForbidden();
    }

    public function test_ai_outreach_logs_call_and_enforces_school_and_class_isolation(): void
    {
        $fixture = $this->seedSchoolFixture();

        $this->actingAs($fixture['teacherA1'])
            ->post(route('ai.outreach.store'), [
                'student_id' => $fixture['studentA1']->id,
                'attendance_id' => $fixture['attendanceA1']->id,
                'channel' => 'ai_call',
                'attendance_status' => 'Absent',
                'message_content' => 'AI calling regarding Ravi Kumar absence.',
                'parent_response' => 'Parent confirmed mild fever.',
                'outcome' => 'Answered',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ai_outreach_logs', [
            'school_id' => $fixture['schoolA']->id,
            'student_id' => $fixture['studentA1']->id,
            'channel' => 'ai_call',
            'outcome' => 'Answered',
            'parent_response' => 'Parent confirmed mild fever.',
        ]);

        // Unassigned class student blocked
        $this->actingAs($fixture['teacherA1'])
            ->post(route('ai.outreach.store'), [
                'student_id' => $fixture['studentA2']->id,
                'channel' => 'message',
                'attendance_status' => 'Absent',
                'message_content' => 'Unauthorized',
                'outcome' => 'Sent',
            ])
            ->assertForbidden();

        // Cross-school student blocked for principal
        $this->actingAs($fixture['principalB'])
            ->post(route('ai.outreach.store'), [
                'student_id' => $fixture['studentA1']->id,
                'channel' => 'message',
                'attendance_status' => 'Absent',
                'message_content' => 'Cross school attempt',
                'outcome' => 'Sent',
            ])
            ->assertForbidden();
    }

    public function test_ai_voice_and_chat_query_returns_scoped_student_details_and_marks(): void
    {
        $fixture = $this->seedSchoolFixture();

        StudentMark::create([
            'school_id' => $fixture['schoolA']->id,
            'student_id' => $fixture['studentA1']->id,
            'class_id' => $fixture['classA1']->id,
            'subject' => 'Mathematics',
            'exam_term' => 'Mid-Term 2026',
            'marks_obtained' => 91,
            'max_marks' => 100,
        ]);

        $response = $this->actingAs($fixture['teacherA1'])
            ->postJson(route('ai.query'), [
                'query' => 'Give me Ravi Kumar details',
            ]);

        $response->assertOk()
            ->assertJsonPath('cards.0.name', 'Ravi Kumar')
            ->assertJsonPath('cards.0.marks.0.subject', 'Mathematics')
            ->assertJsonPath('cards.0.marks.0.score', '91/100');

        // Asking about School B student returns zero cards
        $crossSchool = $this->actingAs($fixture['teacherA1'])
            ->postJson(route('ai.query'), [
                'query' => 'Give me Karthik Chowdary details',
            ]);

        $crossSchool->assertOk()->assertJsonCount(0, 'cards');
    }
}
