<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\DecisionType;
use App\Models\DecisionLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Concerns\CreatesSchoolFixture;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesSchoolFixture;
    use RefreshDatabase;

    public function test_decision_record_is_created_on_approval_and_rejection(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestApprove = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);
        $requestReject = $this->createPendingRequest($fixture['teacherA2'], $fixture['attendanceA2']);

        $this->actingAs($fixture['principalA'])
            ->post(route('principal.requests.approve', $requestApprove), [
                'decision_reason' => 'Confirmed with assembly sheet.',
            ]);

        $this->actingAs($fixture['principalA'])
            ->post(route('principal.requests.reject', $requestReject), [
                'decision_reason' => 'No supporting evidence provided.',
            ]);

        $this->assertDatabaseHas('decision_logs', [
            'correction_request_id' => $requestApprove->id,
            'school_id' => $fixture['schoolA']->id,
            'requested_by' => $fixture['teacherA1']->id,
            'decided_by' => $fixture['principalA']->id,
            'old_status' => AttendanceStatus::Absent->value,
            'proposed_status' => AttendanceStatus::Present->value,
            'final_status' => AttendanceStatus::Present->value,
            'decision' => DecisionType::Approved->value,
        ]);

        $this->assertDatabaseHas('decision_logs', [
            'correction_request_id' => $requestReject->id,
            'school_id' => $fixture['schoolA']->id,
            'requested_by' => $fixture['teacherA2']->id,
            'decided_by' => $fixture['principalA']->id,
            'old_status' => AttendanceStatus::Absent->value,
            'proposed_status' => AttendanceStatus::Present->value,
            'final_status' => AttendanceStatus::Absent->value,
            'decision' => DecisionType::Rejected->value,
            'reason' => 'No supporting evidence provided.',
        ]);

        $this->actingAs($fixture['principalA'])
            ->get(route('principal.audit.index'))
            ->assertOk()
            ->assertSee($fixture['studentA1']->name)
            ->assertSee($fixture['studentA2']->name);
    }

    public function test_decision_log_records_are_immutable(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestA = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);

        $this->actingAs($fixture['principalA'])
            ->post(route('principal.requests.approve', $requestA));

        $log = DecisionLog::firstOrFail();

        $this->expectException(LogicException::class);
        $log->update(['decision' => DecisionType::Rejected]);
    }
}
