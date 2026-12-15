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

        $totalAttendanceRecords = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $assignedClassIds)
            ->count();

        $requestBase = CorrectionRequest::forSchool($schoolId)
            ->where('teacher_id', $teacher->id);

        $pendingRequests = (clone $requestBase)->where('status', CorrectionStatus::Pending)->count();
        $approvedRequests = (clone $requestBase)->where('status', CorrectionStatus::Approved)->count();
        $rejectedRequests = (clone $requestBase)->where('status', CorrectionStatus::Rejected)->count();

        $today = now()->toDateString();
        $todayAttendance = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $assignedClassIds)
            ->whereDate('attendance_date', $today)
            ->get();

        $todayBreakdown = [
            'Present' => $todayAttendance->where('status', AttendanceStatus::Present)->count(),
            'Absent' => $todayAttendance->where('status', AttendanceStatus::Absent)->count(),
            'Late' => $todayAttendance->where('status', AttendanceStatus::Late)->count(),
        ];

        $overallBreakdown = [
            'Present' => Attendance::forSchool($schoolId)->whereIn('class_id', $assignedClassIds)->where('status', AttendanceStatus::Present)->count(),
            'Absent' => Attendance::forSchool($schoolId)->whereIn('class_id', $assignedClassIds)->where('status', AttendanceStatus::Absent)->count(),
            'Late' => Attendance::forSchool($schoolId)->whereIn('class_id', $assignedClassIds)->where('status', AttendanceStatus::Late)->count(),
        ];

        $recentRequests = (clone $requestBase)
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
