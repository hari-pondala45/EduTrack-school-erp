<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $teacher = $request->user();
        $schoolId = (int) $teacher->school_id;

        $assignedClasses = $teacher->assignedClasses()
            ->where('classes.school_id', $schoolId)
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $assignedClassIds = $assignedClasses->pluck('id');

        $totalStudents = Student::forSchool($schoolId)
            ->whereIn('class_id', $assignedClassIds)
            ->count();

        $requestCounts = CorrectionRequest::forSchool($schoolId)
            ->where('teacher_id', $teacher->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingRequests = (int) ($requestCounts[CorrectionStatus::Pending->value] ?? 0);
        $approvedRequests = (int) ($requestCounts[CorrectionStatus::Approved->value] ?? 0);
        $rejectedRequests = (int) ($requestCounts[CorrectionStatus::Rejected->value] ?? 0);

        $today = now()->toDateString();
        $todayCounts = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $assignedClassIds)
            ->whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $todayBreakdown = [
            'Present' => (int) ($todayCounts[AttendanceStatus::Present->value] ?? 0),
            'Absent' => (int) ($todayCounts[AttendanceStatus::Absent->value] ?? 0),
            'Late' => (int) ($todayCounts[AttendanceStatus::Late->value] ?? 0),
        ];

        $overallCounts = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $assignedClassIds)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $overallBreakdown = [
            'Present' => (int) ($overallCounts[AttendanceStatus::Present->value] ?? 0),
            'Absent' => (int) ($overallCounts[AttendanceStatus::Absent->value] ?? 0),
            'Late' => (int) ($overallCounts[AttendanceStatus::Late->value] ?? 0),
        ];

        $totalAttendanceRecords = $overallBreakdown['Present'] + $overallBreakdown['Absent'] + $overallBreakdown['Late'];

        $recentRequests = CorrectionRequest::forSchool($schoolId)
            ->where('teacher_id', $teacher->id)
            ->with(['student', 'schoolClass', 'attendance', 'decider'])
            ->latest('requested_at')
            ->limit(6)
            ->get();

        return view('teacher.dashboard', [
            'school' => $teacher->school,
            'assignedClasses' => $assignedClasses,
            'totalStudents' => $totalStudents,
            'totalAttendanceRecords' => $totalAttendanceRecords,
            'pendingRequests' => $pendingRequests,
            'approvedRequests' => $approvedRequests,
            'rejectedRequests' => $rejectedRequests,
            'todayBreakdown' => $todayBreakdown,
            'overallBreakdown' => $overallBreakdown,
            'recentRequests' => $recentRequests,
        ]);
    }
}
