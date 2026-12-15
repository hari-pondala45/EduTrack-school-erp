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

        $requestBase = CorrectionRequest::forSchool($schoolId);

        $pendingCount = (clone $requestBase)->where('status', CorrectionStatus::Pending)->count();
        $approvedCount = (clone $requestBase)->where('status', CorrectionStatus::Approved)->count();
        $rejectedCount = (clone $requestBase)->where('status', CorrectionStatus::Rejected)->count();
        $totalRequests = (clone $requestBase)->count();

        $totalStudents = Student::forSchool($schoolId)->count();
        $totalClasses = SchoolClass::forSchool($schoolId)->count();

        $attendanceSummary = [
            'Present' => Attendance::forSchool($schoolId)->where('status', AttendanceStatus::Present)->count(),
            'Absent' => Attendance::forSchool($schoolId)->where('status', AttendanceStatus::Absent)->count(),
            'Late' => Attendance::forSchool($schoolId)->where('status', AttendanceStatus::Late)->count(),
        ];

        $pendingQueue = (clone $requestBase)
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
