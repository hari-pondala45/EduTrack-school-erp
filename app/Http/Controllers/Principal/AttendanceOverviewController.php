<?php

namespace App\Http\Controllers\Principal;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceOverviewController extends Controller
{
    public function index(Request $request): View
    {
        $principal = $request->user();
        $schoolId = (int) $principal->school_id;

        $classes = SchoolClass::forSchool($schoolId)->orderBy('name')->get();
        $schoolClassIds = $classes->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if ($selectedClassId !== null && ! in_array($selectedClassId, $schoolClassIds, true)) {
            abort(403, 'You cannot view attendance for a class outside your school.');
        }

        $selectedDate = $request->filled('attendance_date')
            ? $request->string('attendance_date')->toString()
            : now()->toDateString();

        $selectedStatus = $request->filled('status') ? $request->string('status')->toString() : null;

        $summaryBase = Attendance::forSchool($schoolId)
            ->whereDate('attendance_date', $selectedDate)
            ->when($selectedClassId !== null, fn ($q) => $q->where('class_id', $selectedClassId));

        $statusCounts = (clone $summaryBase)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($statusCounts[AttendanceStatus::Present->value] ?? 0);
        $absent = (int) ($statusCounts[AttendanceStatus::Absent->value] ?? 0);
        $late = (int) ($statusCounts[AttendanceStatus::Late->value] ?? 0);

        $counts = [
            'All' => $present + $absent + $late,
            'Present' => $present,
            'Absent' => $absent,
            'Late' => $late,
        ];

        $records = (clone $summaryBase)
            ->with([
                'student.marks',
                'student.outreachLogs' => fn ($q) => $q->latest()->limit(1),
                'schoolClass',
            ])
            ->when($selectedStatus !== null, fn ($q) => $q->where('status', $selectedStatus))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->whereHas('student', fn ($sq) => $sq->where('name', 'like', $term)->orWhere('admission_number', 'like', $term));
            })
            ->orderBy('class_id')
            ->orderBy('student_id')
            ->paginate(15)
            ->withQueryString();

        $availableDates = Attendance::forSchool($schoolId)
            ->select('attendance_date')
            ->distinct()
            ->orderByDesc('attendance_date')
            ->pluck('attendance_date')
            ->map(fn ($d): string => $d->toDateString());

        return view('principal.attendance.index', [
            'classes' => $classes,
            'records' => $records,
            'counts' => $counts,
            'selectedDate' => $selectedDate,
            'selectedClassId' => $selectedClassId,
            'selectedStatus' => $selectedStatus,
            'availableDates' => $availableDates,
        ]);
    }
}
