<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Exceptions\AttendanceCorrectionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCorrectionRequest;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\Student;
use App\Services\AttendanceCorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CorrectionRequestController extends Controller
{
    public function __construct(
        private readonly AttendanceCorrectionService $correctionService,
    ) {}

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
            abort(403, 'You are not authorized to filter by this class.');
        }

        $requests = CorrectionRequest::forSchool($schoolId)
            ->where('teacher_id', $teacher->id)
            ->with(['student', 'schoolClass', 'attendance', 'decider'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($selectedClassId !== null, fn ($q) => $q->where('class_id', $selectedClassId))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->whereHas('student', fn ($sq) => $sq->where('name', 'like', $term)->orWhere('admission_number', 'like', $term));
            })
            ->latest('requested_at')
            ->paginate(10)
            ->withQueryString();

        return view('teacher.corrections.index', [
            'requests' => $requests,
            'assignedClasses' => $assignedClasses,
            'statuses' => CorrectionStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $teacher = $request->user();
        $schoolId = (int) $teacher->school_id;

        $assignedClasses = $teacher->assignedClasses()
            ->where('classes.school_id', $schoolId)
            ->orderBy('name')
            ->get();

        $preselectedAttendance = null;
        if ($request->filled('attendance_id')) {
            $preselectedAttendance = Attendance::query()
                ->with(['student', 'schoolClass'])
                ->findOrFail($request->integer('attendance_id'));

            Gate::authorize('requestCorrection', $preselectedAttendance);
        }

        $defaultClassId = old('class_id')
            ?? $preselectedAttendance?->class_id
            ?? $assignedClasses->first()?->id;

        $students = collect();
        if ($defaultClassId !== null && $assignedClasses->contains('id', (int) $defaultClassId)) {
            $students = Student::forSchool($schoolId)
                ->where('class_id', (int) $defaultClassId)
                ->orderBy('name')
                ->get();
        }

        $availableDates = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $assignedClasses->pluck('id'))
            ->select('attendance_date')
            ->distinct()
            ->orderByDesc('attendance_date')
            ->pluck('attendance_date')
            ->map(fn ($d): string => $d->toDateString());

        return view('teacher.corrections.create', [
            'assignedClasses' => $assignedClasses,
            'students' => $students,
            'preselectedAttendance' => $preselectedAttendance,
            'availableDates' => $availableDates,
            'statuses' => AttendanceStatus::cases(),
            'defaultClassId' => $defaultClassId,
        ]);
    }

    public function store(StoreCorrectionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $correction = $this->correctionService->submitRequest(
                teacher: $request->user(),
                classId: (int) $validated['class_id'],
                studentId: (int) $validated['student_id'],
                attendanceDate: (string) $validated['attendance_date'],
                proposedStatus: AttendanceStatus::from((string) $validated['proposed_status']),
                reason: (string) $validated['reason'],
            );
        } catch (AttendanceCorrectionException $exception) {
            return back()
                ->withInput()
                ->withErrors([$exception->field ?? 'attendance_date' => $exception->getMessage()]);
        }

        return redirect()
            ->route('teacher.corrections.index')
            ->with('success', "Correction request #{$correction->id} has been submitted to the principal for review.");
    }
}
