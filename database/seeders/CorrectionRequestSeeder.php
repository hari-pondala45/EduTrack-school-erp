<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Enums\DecisionType;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\DecisionLog;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class CorrectionRequestSeeder extends Seeder
{
    public function run(): void
    {
        $today = CarbonImmutable::today();

        $sunrise = School::where('code', 'SPS')->firstOrFail();
        $greenValley = School::where('code', 'GVHS')->firstOrFail();

        $spsPrincipal = User::where('email', 'principal.sunrise@edutrack.test')->firstOrFail();
        $spsTeacher1 = User::where('email', 'teacher.sunrise@edutrack.test')->firstOrFail();
        $spsTeacher2 = User::where('email', 'teacher2.sunrise@edutrack.test')->firstOrFail();

        $gvPrincipal = User::where('email', 'principal.greenvalley@edutrack.test')->firstOrFail();
        $gvTeacher1 = User::where('email', 'teacher.greenvalley@edutrack.test')->firstOrFail();
        $gvTeacher2 = User::where('email', 'teacher2.greenvalley@edutrack.test')->firstOrFail();

        // 1. Sunrise Pending Request (Ravi Kumar - Absent -> Present)
        $this->seedPendingRequest(
            schoolId: $sunrise->id,
            admissionNumber: 'SPS-10A-001',
            date: $today->subDays(1)->toDateString(),
            teacherId: $spsTeacher1->id,
            proposedStatus: AttendanceStatus::Present,
            reason: 'Student was present in morning assembly and lab; mistakenly marked absent during roll call.',
            requestedAt: now()->subHours(5)
        );

        // 2. Sunrise Pending Request (Sneha Patel - Late -> Present)
        $this->seedPendingRequest(
            schoolId: $sunrise->id,
            admissionNumber: 'SPS-10A-002',
            date: $today->subDays(2)->toDateString(),
            teacherId: $spsTeacher1->id,
            proposedStatus: AttendanceStatus::Present,
            reason: 'School bus arrived on time; student was in the counselor office with prior permission.',
            requestedAt: now()->subHours(3)
        );

        // 3. Sunrise Approved Request (Aarav Menon)
        $this->seedDecidedRequest(
            schoolId: $sunrise->id,
            admissionNumber: 'SPS-10A-003',
            date: $today->subDays(3)->toDateString(),
            teacherId: $spsTeacher1->id,
            deciderId: $spsPrincipal->id,
            proposedStatus: AttendanceStatus::Present,
            reason: 'Represented school at inter-school science quiz; attendance sheet verified by coordinator.',
            decision: DecisionType::Approved,
            decisionReason: 'Verified with science club coordinator roster.',
            requestedAt: now()->subDays(2)->subHours(4),
            decidedAt: now()->subDays(2)
        );

        // 4. Sunrise Rejected Request (Nisha Rao - Section B)
        $this->seedDecidedRequest(
            schoolId: $sunrise->id,
            admissionNumber: 'SPS-10B-001',
            date: $today->subDays(4)->toDateString(),
            teacherId: $spsTeacher2->id,
            deciderId: $spsPrincipal->id,
            proposedStatus: AttendanceStatus::Present,
            reason: 'Parent called after noon stating student would attend afternoon session.',
            decision: DecisionType::Rejected,
            decisionReason: 'Student did not check in at the front desk or attend any afternoon periods.',
            requestedAt: now()->subDays(3)->subHours(5),
            decidedAt: now()->subDays(3)
        );

        // 5. Green Valley Pending Request
        $this->seedPendingRequest(
            schoolId: $greenValley->id,
            admissionNumber: 'GVHS-9A-001',
            date: $today->subDays(1)->toDateString(),
            teacherId: $gvTeacher1->id,
            proposedStatus: AttendanceStatus::Late,
            reason: 'Student arrived 10 minutes after homeroom bell with medical slip; marked absent in error.',
            requestedAt: now()->subHours(4)
        );

        // 6. Green Valley Approved Request
        $this->seedDecidedRequest(
            schoolId: $greenValley->id,
            admissionNumber: 'GVHS-9A-002',
            date: $today->subDays(3)->toDateString(),
            teacherId: $gvTeacher1->id,
            deciderId: $gvPrincipal->id,
            proposedStatus: AttendanceStatus::Present,
            reason: 'Attended morning NCC parade on campus before first period.',
            decision: DecisionType::Approved,
            decisionReason: 'Confirmed with NCC officer attendance register.',
            requestedAt: now()->subDays(2)->subHours(6),
            decidedAt: now()->subDays(2)->subHours(1)
        );

        // 7. Green Valley Rejected Request
        $this->seedDecidedRequest(
            schoolId: $greenValley->id,
            admissionNumber: 'GVHS-9B-002',
            date: $today->subDays(4)->toDateString(),
            teacherId: $gvTeacher2->id,
            deciderId: $gvPrincipal->id,
            proposedStatus: AttendanceStatus::Present,
            reason: 'Student claims biometric punch failed at main gate.',
            decision: DecisionType::Rejected,
            decisionReason: 'CCTV and gate log confirm student was on leave for the full day.',
            requestedAt: now()->subDays(3)->subHours(2),
            decidedAt: now()->subDays(2)->subHours(18)
        );
    }

    private function seedPendingRequest(
        int $schoolId,
        string $admissionNumber,
        string $date,
        int $teacherId,
        AttendanceStatus $proposedStatus,
        string $reason,
        \DateTimeInterface $requestedAt
    ): void {
        $student = Student::where('school_id', $schoolId)
            ->where('admission_number', $admissionNumber)
            ->firstOrFail();

        $attendance = Attendance::where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $date)
            ->firstOrFail();

        if ($attendance->status === $proposedStatus) {
            $attendance->update([
                'status' => $proposedStatus === AttendanceStatus::Present
                    ? AttendanceStatus::Absent
                    : AttendanceStatus::Present,
            ]);
            $attendance->refresh();
        }

        CorrectionRequest::firstOrCreate(
            [
                'school_id' => $schoolId,
                'attendance_id' => $attendance->id,
                'status' => CorrectionStatus::Pending,
            ],
            [
                'teacher_id' => $teacherId,
                'student_id' => $student->id,
                'class_id' => $student->class_id,
                'current_status' => $attendance->status,
                'proposed_status' => $proposedStatus,
                'reason' => $reason,
                'requested_at' => $requestedAt,
            ]
        );
    }

    private function seedDecidedRequest(
        int $schoolId,
        string $admissionNumber,
        string $date,
        int $teacherId,
        int $deciderId,
        AttendanceStatus $proposedStatus,
        string $reason,
        DecisionType $decision,
        string $decisionReason,
        \DateTimeInterface $requestedAt,
        \DateTimeInterface $decidedAt
    ): void {
        $student = Student::where('school_id', $schoolId)
            ->where('admission_number', $admissionNumber)
            ->firstOrFail();

        $attendance = Attendance::where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', $date)
            ->firstOrFail();

        $existing = CorrectionRequest::where('attendance_id', $attendance->id)->first();
        if ($existing !== null) {
            return;
        }

        $oldStatus = $attendance->status === $proposedStatus
            ? AttendanceStatus::Absent
            : $attendance->status;

        $finalStatus = $decision === DecisionType::Approved ? $proposedStatus : $oldStatus;

        $attendance->update(['status' => $finalStatus]);

        $request = CorrectionRequest::create([
            'school_id' => $schoolId,
            'attendance_id' => $attendance->id,
            'teacher_id' => $teacherId,
            'student_id' => $student->id,
            'class_id' => $student->class_id,
            'current_status' => $oldStatus,
            'proposed_status' => $proposedStatus,
            'reason' => $reason,
            'status' => $decision === DecisionType::Approved
                ? CorrectionStatus::Approved
                : CorrectionStatus::Rejected,
            'decided_by' => $deciderId,
            'decision_reason' => $decisionReason,
            'requested_at' => $requestedAt,
            'decided_at' => $decidedAt,
        ]);

        DecisionLog::create([
            'correction_request_id' => $request->id,
            'school_id' => $schoolId,
            'requested_by' => $teacherId,
            'decided_by' => $deciderId,
            'old_status' => $oldStatus,
            'proposed_status' => $proposedStatus,
            'final_status' => $finalStatus,
            'decision' => $decision,
            'reason' => $decisionReason,
            'created_at' => $decidedAt,
        ]);
    }
}
