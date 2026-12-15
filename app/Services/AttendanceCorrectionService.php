<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Enums\DecisionType;
use App\Exceptions\AttendanceCorrectionException;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\DecisionLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class AttendanceCorrectionService
{
    /**
     * Submit a new attendance correction request for an assigned class.
     *
     * @throws AuthorizationException
     * @throws AttendanceCorrectionException
     */
    public function submitRequest(
        User $teacher,
        int $classId,
        int $studentId,
        string $attendanceDate,
        AttendanceStatus $proposedStatus,
        string $reason,
    ): CorrectionRequest {
        if (! $teacher->isTeacher()) {
            throw new AuthorizationException('Only teachers can submit attendance correction requests.');
        }

        $schoolId = (int) $teacher->school_id;

        $schoolClass = SchoolClass::query()->find($classId);
        if ($schoolClass === null || (int) $schoolClass->school_id !== $schoolId) {
            throw new AuthorizationException('You cannot access classes outside your assigned school.');
        }

        if (! $teacher->isAssignedToClass($classId)) {
            throw new AuthorizationException('You are not assigned to this class.');
        }

        $student = Student::query()->find($studentId);
        if ($student === null || (int) $student->school_id !== $schoolId) {
            throw new AuthorizationException('You cannot access students outside your assigned school.');
        }

        if ((int) $student->class_id !== $classId) {
            throw new AttendanceCorrectionException(
                'Selected student does not belong to the chosen class.',
                field: 'student_id',
            );
        }

        $attendance = Attendance::query()
            ->where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->where('student_id', $studentId)
            ->whereDate('attendance_date', $attendanceDate)
            ->first();

        if ($attendance === null) {
            throw new AttendanceCorrectionException(
                'No attendance record exists for this student on the selected date.',
                field: 'attendance_date',
            );
        }

        if ($attendance->status === $proposedStatus) {
            throw new AttendanceCorrectionException(
                'Proposed status must be different from the current attendance status.',
                field: 'proposed_status',
            );
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new AttendanceCorrectionException(
                'A correction reason is required.',
                field: 'reason',
            );
        }

        return DB::transaction(function () use ($schoolId, $teacher, $student, $schoolClass, $attendance, $proposedStatus, $trimmedReason): CorrectionRequest {
            $hasPendingRequest = CorrectionRequest::query()
                ->where('attendance_id', $attendance->id)
                ->where('status', CorrectionStatus::Pending)
                ->lockForUpdate()
                ->exists();

            if ($hasPendingRequest) {
                throw new AttendanceCorrectionException(
                    'A pending correction request already exists for this attendance record.',
                    field: 'attendance_date',
                );
            }

            return CorrectionRequest::create([
                'school_id' => $schoolId,
                'attendance_id' => $attendance->id,
                'teacher_id' => $teacher->id,
                'student_id' => $student->id,
                'class_id' => $schoolClass->id,
                'current_status' => $attendance->status,
                'proposed_status' => $proposedStatus,
                'reason' => $trimmedReason,
                'status' => CorrectionStatus::Pending,
                'requested_at' => now(),
            ]);
        });
    }

    /**
     * Approve a pending correction request inside an atomic row-locked transaction.
     *
     * @throws AuthorizationException
     * @throws AttendanceCorrectionException
     */
    public function approveRequest(
        User $principal,
        CorrectionRequest $correctionRequest,
        ?string $decisionReason = null,
    ): CorrectionRequest {
        $this->ensurePrincipalCanDecide($principal, $correctionRequest);

        $cleanReason = $decisionReason !== null ? trim($decisionReason) : null;
        if ($cleanReason === '') {
            $cleanReason = null;
        }

        return DB::transaction(function () use ($principal, $correctionRequest, $cleanReason): CorrectionRequest {
            /** @var CorrectionRequest $lockedRequest */
            $lockedRequest = CorrectionRequest::query()
                ->where('id', $correctionRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePrincipalCanDecide($principal, $lockedRequest);
            $this->ensureRequestIsStillPending($lockedRequest);

            /** @var Attendance $attendance */
            $attendance = Attendance::query()
                ->where('id', $lockedRequest->attendance_id)
                ->where('school_id', $principal->school_id)
                ->lockForUpdate()
                ->firstOrFail();

            $decidedAt = now();

            $attendance->update([
                'status' => $lockedRequest->proposed_status,
            ]);

            $lockedRequest->update([
                'status' => CorrectionStatus::Approved,
                'decided_by' => $principal->id,
                'decision_reason' => $cleanReason,
                'decided_at' => $decidedAt,
            ]);

            DecisionLog::create([
                'correction_request_id' => $lockedRequest->id,
                'school_id' => $lockedRequest->school_id,
                'requested_by' => $lockedRequest->teacher_id,
                'decided_by' => $principal->id,
                'old_status' => $lockedRequest->current_status,
                'proposed_status' => $lockedRequest->proposed_status,
                'final_status' => $lockedRequest->proposed_status,
                'decision' => DecisionType::Approved,
                'reason' => $cleanReason ?? 'Approved by principal.',
                'created_at' => $decidedAt,
            ]);

            return $lockedRequest->fresh(['student', 'schoolClass', 'teacher', 'decider', 'decisionLog', 'attendance']);
        });
    }

    /**
     * Reject a pending correction request inside an atomic row-locked transaction.
     *
     * @throws AuthorizationException
     * @throws AttendanceCorrectionException
     */
    public function rejectRequest(
        User $principal,
        CorrectionRequest $correctionRequest,
        string $decisionReason,
    ): CorrectionRequest {
        $this->ensurePrincipalCanDecide($principal, $correctionRequest);

        $cleanReason = trim($decisionReason);
        if ($cleanReason === '') {
            throw new AttendanceCorrectionException(
                'A rejection reason is mandatory when rejecting a correction request.',
                field: 'decision_reason',
            );
        }

        return DB::transaction(function () use ($principal, $correctionRequest, $cleanReason): CorrectionRequest {
            /** @var CorrectionRequest $lockedRequest */
            $lockedRequest = CorrectionRequest::query()
                ->where('id', $correctionRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePrincipalCanDecide($principal, $lockedRequest);
            $this->ensureRequestIsStillPending($lockedRequest);

            $decidedAt = now();

            $lockedRequest->update([
                'status' => CorrectionStatus::Rejected,
                'decided_by' => $principal->id,
                'decision_reason' => $cleanReason,
                'decided_at' => $decidedAt,
            ]);

            DecisionLog::create([
                'correction_request_id' => $lockedRequest->id,
                'school_id' => $lockedRequest->school_id,
                'requested_by' => $lockedRequest->teacher_id,
                'decided_by' => $principal->id,
                'old_status' => $lockedRequest->current_status,
                'proposed_status' => $lockedRequest->proposed_status,
                'final_status' => $lockedRequest->current_status,
                'decision' => DecisionType::Rejected,
                'reason' => $cleanReason,
                'created_at' => $decidedAt,
            ]);

            return $lockedRequest->fresh(['student', 'schoolClass', 'teacher', 'decider', 'decisionLog', 'attendance']);
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function ensurePrincipalCanDecide(User $principal, CorrectionRequest $correctionRequest): void
    {
        if (! $principal->isPrincipal()) {
            throw new AuthorizationException('Only principals can approve or reject correction requests.');
        }

        if (! $principal->belongsToSchool((int) $correctionRequest->school_id)) {
            throw new AuthorizationException('You cannot decide on correction requests belonging to another school.');
        }
    }

    /**
     * @throws AttendanceCorrectionException
     */
    private function ensureRequestIsStillPending(CorrectionRequest $correctionRequest): void
    {
        $hasAuditRecord = DecisionLog::query()
            ->where('correction_request_id', $correctionRequest->id)
            ->exists();

        if (! $correctionRequest->isPending() || $hasAuditRecord) {
            throw new AttendanceCorrectionException(
                "This correction request has already been processed ({$correctionRequest->status->value}). Duplicate decisions are not permitted.",
                field: 'status',
                code: 409,
            );
        }
    }
}
