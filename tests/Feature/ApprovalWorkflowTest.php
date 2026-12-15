<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Enums\UserRole;
use App\Exceptions\AttendanceCorrectionException;
use App\Models\User;
use App\Services\AttendanceCorrectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesSchoolFixture;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use CreatesSchoolFixture;
    use RefreshDatabase;

    public function test_successful_approval_updates_attendance_and_request_status(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestA = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);

        $response = $this->actingAs($fixture['principalA'])
            ->post(route('principal.requests.approve', $requestA), [
                'decision_reason' => 'Verified with morning assembly register.',
            ]);

        $response->assertRedirect(route('principal.requests.show', $requestA));
        $response->assertSessionHas('success');

        $fixture['attendanceA1']->refresh();
        $requestA->refresh();

        $this->assertSame(AttendanceStatus::Present, $fixture['attendanceA1']->status);
        $this->assertSame(CorrectionStatus::Approved, $requestA->status);
        $this->assertSame($fixture['principalA']->id, $requestA->decided_by);
        $this->assertNotNull($requestA->decided_at);
    }

    public function test_rejection_requires_reason_and_leaves_attendance_unchanged(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestA = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);

        $emptyReasonResponse = $this->actingAs($fixture['principalA'])
            ->from(route('principal.requests.show', $requestA))
            ->post(route('principal.requests.reject', $requestA), [
                'decision_reason' => '',
            ]);

        $emptyReasonResponse->assertSessionHasErrors('decision_reason');
        $requestA->refresh();
        $this->assertSame(CorrectionStatus::Pending, $requestA->status);

        $rejectResponse = $this->actingAs($fixture['principalA'])
            ->post(route('principal.requests.reject', $requestA), [
                'decision_reason' => 'Gate log shows student arrived after noon.',
            ]);

        $rejectResponse->assertRedirect(route('principal.requests.show', $requestA));
        $rejectResponse->assertSessionHas('success');

        $fixture['attendanceA1']->refresh();
        $requestA->refresh();

        $this->assertSame(AttendanceStatus::Absent, $fixture['attendanceA1']->status);
        $this->assertSame(CorrectionStatus::Rejected, $requestA->status);
        $this->assertSame('Gate log shows student arrived after noon.', $requestA->decision_reason);
    }

    public function test_duplicate_approval_is_blocked_without_creating_duplicate_logs(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestA = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);

        $this->actingAs($fixture['principalA'])
            ->post(route('principal.requests.approve', $requestA))
            ->assertRedirect(route('principal.requests.show', $requestA));

        $duplicateResponse = $this->actingAs($fixture['principalA'])
            ->from(route('principal.requests.show', $requestA))
            ->post(route('principal.requests.approve', $requestA));

        $duplicateResponse->assertRedirect(route('principal.requests.show', $requestA));
        $duplicateResponse->assertSessionHas('error');

        $this->assertDatabaseCount('decision_logs', 1);
    }

    public function test_competing_decisions_cannot_produce_multiple_outcomes(): void
    {
        $fixture = $this->seedSchoolFixture();
        $requestA = $this->createPendingRequest($fixture['teacherA1'], $fixture['attendanceA1']);

        $secondPrincipal = User::create([
            'school_id' => $fixture['schoolA']->id,
            'name' => 'Vice Principal Sunrise',
            'email' => 'vp.sunrise@edutrack.test',
            'password' => Hash::make('Password@123'),
            'role' => UserRole::Principal,
        ]);

        /** @var AttendanceCorrectionService $service */
        $service = app(AttendanceCorrectionService::class);

        $service->approveRequest($fixture['principalA'], $requestA, 'Approved first.');

        $this->expectException(AttendanceCorrectionException::class);
        try {
            $service->rejectRequest($secondPrincipal, $requestA, 'Competing rejection attempt.');
        } finally {
            $requestA->refresh();
            $fixture['attendanceA1']->refresh();
            $this->assertSame(CorrectionStatus::Approved, $requestA->status);
            $this->assertSame(AttendanceStatus::Present, $fixture['attendanceA1']->status);
            $this->assertSame($fixture['principalA']->id, $requestA->decided_by);
            $this->assertDatabaseCount('decision_logs', 1);
        }
    }
}
