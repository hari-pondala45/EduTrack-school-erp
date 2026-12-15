<?php

namespace App\Http\Controllers\Principal;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\DecisionLog;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrincipalDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $principal = $request->user();
        $schoolId = (int) $principal->school_id;

        $requestCounts = CorrectionRequest::forSchool($schoolId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingCount = (int) ($requestCounts[CorrectionStatus::Pending->value] ?? 0);
        $approvedCount = (int) ($requestCounts[CorrectionStatus::Approved->value] ?? 0);
        $rejectedCount = (int) ($requestCounts[CorrectionStatus::Rejected->value] ?? 0);
        $totalRequests = $pendingCount + $approvedCount + $rejectedCount;

        $totalStudents = Student::forSchool($schoolId)->count();
        $totalClasses = SchoolClass::forSchool($schoolId)->count();

        $attendanceCounts = Attendance::forSchool($schoolId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $attendanceSummary = [
            'Present' => (int) ($attendanceCounts[AttendanceStatus::Present->value] ?? 0),
            'Absent' => (int) ($attendanceCounts[AttendanceStatus::Absent->value] ?? 0),
            'Late' => (int) ($attendanceCounts[AttendanceStatus::Late->value] ?? 0),
        ];

        $pendingQueue = CorrectionRequest::forSchool($schoolId)
            ->where('status', CorrectionStatus::Pending)
            ->with(['student', 'schoolClass', 'teacher', 'attendance'])
            ->oldest('requested_at')
            ->limit(5)
            ->get();

        $recentDecisions = DecisionLog::forSchool($schoolId)
            ->with(['correctionRequest.student', 'correctionRequest.schoolClass', 'requester', 'decider'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('principal.dashboard', [
            'school' => $principal->school,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'totalRequests' => $totalRequests,
            'totalStudents' => $totalStudents,
            'totalClasses' => $totalClasses,
            'attendanceSummary' => $attendanceSummary,
            'pendingQueue' => $pendingQueue,
            'recentDecisions' => $recentDecisions,
        ]);
    }
}
