<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();
        $schoolId = (int) $teacher->school_id;

        $assignedClasses = $teacher->assignedClasses()
            ->where('classes.school_id', $schoolId)
            ->orderBy('name')
            ->get();

        $assignedClassIds = $assignedClasses->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if ($selectedClassId !== null && ! in_array($selectedClassId, $assignedClassIds, true)) {
            abort(403, 'You are not authorized to view attendance for this class.');
        }

        $query = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $assignedClassIds)
            ->with([
                'student',
                'schoolClass',
                'correctionRequests' => fn ($q) => $q
                    ->where('school_id', $schoolId)
                    ->where('status', CorrectionStatus::Pending),
            ])
            ->when($selectedClassId !== null, fn ($q) => $q->where('class_id', $selectedClassId))
            ->when($request->filled('attendance_date'), fn ($q) => $q->whereDate('attendance_date', $request->string('attendance_date')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->whereHas('student', fn ($sq) => $sq->where('name', 'like', $term)->orWhere('admission_number', 'like', $term));
            })
            ->orderByDesc('attendance_date')
            ->orderBy('class_id')
            ->orderBy('student_id');

        $records = $query->paginate(12)->withQueryString();

        $availableDates = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $assignedClassIds)
            ->select('attendance_date')
            ->distinct()
            ->orderByDesc('attendance_date')
            ->pluck('attendance_date')
            ->map(fn ($date): string => $date->toDateString());

        return view('teacher.attendance.index', [
            'records' => $records,
            'assignedClasses' => $assignedClasses,
            'availableDates' => $availableDates,
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $schoolId = (int) $teacher->school_id;
        $assignedClassIds = $teacher->assignedClasses()
            ->where('classes.school_id', $schoolId)
            ->pluck('classes.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $classId = (int) $request->integer('class_id');
        if ($classId <= 0 || ! in_array($classId, $assignedClassIds, true)) {
            abort(403, 'You are not authorized to access this class.');
        }

        $students = Student::forSchool($schoolId)
            ->where('class_id', $classId)
            ->orderBy('name')
            ->get(['id', 'name', 'admission_number']);

        $studentId = $request->integer('student_id');
        $date = $request->string('attendance_date')->toString();

        $attendancePayload = null;
        if ($studentId > 0 && $date !== '') {
            $student = $students->firstWhere('id', $studentId);
            if ($student === null) {
                abort(403, 'Student does not belong to your assigned class.');
            }

            $attendance = Attendance::forSchool($schoolId)
                ->where('class_id', $classId)
                ->where('student_id', $studentId)
                ->whereDate('attendance_date', $date)
                ->first();

            if ($attendance !== null) {
                $hasPending = $attendance->correctionRequests()
                    ->where('status', CorrectionStatus::Pending)
                    ->exists();

                $attendancePayload = [
                    'id' => $attendance->id,
                    'status' => $attendance->status->value,
                    'has_pending' => $hasPending,
                ];
            }
        }

        return response()->json([
            'students' => $students,
            'attendance' => $attendancePayload,
        ]);
    }

    public function mark(Request $request): View
    {
        $teacher = $request->user();
        $schoolId = (int) $teacher->school_id;

        $assignedClasses = $teacher->assignedClasses()
            ->where('classes.school_id', $schoolId)
            ->orderBy('name')
            ->get();

        $assignedClassIds = $assignedClasses->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $selectedClassId = $request->filled('class_id')
            ? (int) $request->input('class_id')
            : ($assignedClassIds[0] ?? null);

        if ($selectedClassId !== null && ! in_array($selectedClassId, $assignedClassIds, true)) {
            abort(403, 'You are not authorized to mark attendance for this class.');
        }

        $selectedDate = $request->filled('attendance_date')
            ? $request->string('attendance_date')->toString()
            : now()->toDateString();

        $students = collect();
        $existingAttendance = collect();

        if ($selectedClassId !== null) {
            $students = Student::forSchool($schoolId)
                ->where('class_id', $selectedClassId)
                ->orderBy('name')
                ->get();

            $existingAttendance = Attendance::forSchool($schoolId)
                ->where('class_id', $selectedClassId)
                ->whereDate('attendance_date', $selectedDate)
                ->get()
                ->keyBy('student_id');
        }

        return view('teacher.attendance.mark', [
            'assignedClasses' => $assignedClasses,
            'selectedClassId' => $selectedClassId,
            'selectedDate' => $selectedDate,
            'students' => $students,
            'existingAttendance' => $existingAttendance,
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function storeDaily(Request $request): RedirectResponse
    {
        $teacher = $request->user();
        $schoolId = (int) $teacher->school_id;

        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'attendance_date' => ['required', 'date'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', Rule::enum(AttendanceStatus::class)],
        ]);

        $classId = (int) $validated['class_id'];
        if (! $teacher->isAssignedToClass($classId)) {
            abort(403, 'You are not authorized to mark attendance for this class.');
        }

        $date = (string) $validated['attendance_date'];
        $studentIds = Student::forSchool($schoolId)
            ->where('class_id', $classId)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($schoolId, $classId, $date, $validated, $studentIds, &$createdCount, &$skippedCount): void {
            foreach ($validated['statuses'] as $studentId => $statusValue) {
                $sid = (int) $studentId;
                if (! in_array($sid, $studentIds, true)) {
                    abort(403, 'Student does not belong to your assigned class.');
                }

                $exists = Attendance::forSchool($schoolId)
                    ->where('student_id', $sid)
                    ->whereDate('attendance_date', $date)
                    ->exists();

                if ($exists) {
                    $skippedCount++;

                    continue;
                }

                Attendance::create([
                    'school_id' => $schoolId,
                    'class_id' => $classId,
                    'student_id' => $sid,
                    'attendance_date' => $date,
                    'status' => $statusValue,
                ]);
                $createdCount++;
            }
        });

        $message = $createdCount > 0
            ? "Saved attendance for {$createdCount} student(s) on {$date}."
            : "Attendance for {$date} was already recorded.";

        if ($skippedCount > 0 && $createdCount > 0) {
            $message .= " ({$skippedCount} existing record(s) preserved — use Correction Request to modify them.)";
        }

        return redirect()
            ->route('teacher.attendance.index', ['class_id' => $classId, 'attendance_date' => $date])
            ->with('success', $message);
    }
}
