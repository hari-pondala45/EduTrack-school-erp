<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\AiOutreachLog;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AiSchoolAssistantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiOutreachController extends Controller
{
    public function __construct(
        private readonly AiSchoolAssistantService $assistantService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $schoolId = (int) $user->school_id;

        $classesQuery = $user->isTeacher()
            ? $user->assignedClasses()->where('classes.school_id', $schoolId)
            : SchoolClass::forSchool($schoolId);

        $classes = $classesQuery->orderBy('name')->get();
        $allowedClassIds = $classes->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if ($selectedClassId !== null && ! in_array($selectedClassId, $allowedClassIds, true)) {
            abort(403, 'You are not authorized to access AI outreach for this class.');
        }

        $selectedDate = $request->filled('attendance_date')
            ? $request->string('attendance_date')->toString()
            : now()->toDateString();

        $students = Student::forSchool($schoolId)
            ->whereIn('class_id', $allowedClassIds)
            ->when($selectedClassId !== null, fn ($q) => $q->where('class_id', $selectedClassId))
            ->with([
                'school',
                'schoolClass',
                'marks',
                'attendances' => fn ($q) => $q->orderByDesc('attendance_date'),
                'outreachLogs' => fn ($q) => $q->latest()->limit(1),
            ])
            ->orderBy('class_id')
            ->orderBy('name')
            ->get();

        $dailyAttendance = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $allowedClassIds)
            ->whereDate('attendance_date', $selectedDate)
            ->when($selectedClassId !== null, fn ($q) => $q->where('class_id', $selectedClassId))
            ->get()
            ->keyBy('student_id');

        $outreachTargetRows = $students->map(function (Student $student) use ($dailyAttendance, $selectedDate): array {
            /** @var Attendance|null $att */
            $att = $dailyAttendance->get($student->id);
            $status = $att?->status?->value ?? 'Not Marked';

            return [
                'student' => $student,
                'attendance' => $att,
                'status' => $status,
                'average_marks' => $student->averageMarksPercentage(),
                'draft_message' => $this->assistantService->buildMessageDraft($student, $status, $selectedDate),
            ];
        })->when($request->filled('status'), fn ($col) => $col->where('status', $request->string('status')->toString()))
            ->values();

        $recentLogs = AiOutreachLog::forSchool($schoolId)
            ->whereIn('student_id', $students->pluck('id'))
            ->with(['student.schoolClass', 'initiator'])
            ->latest()
            ->limit(15)
            ->get();

        $availableDates = Attendance::forSchool($schoolId)
            ->whereIn('class_id', $allowedClassIds)
            ->select('attendance_date')
            ->distinct()
            ->orderByDesc('attendance_date')
            ->pluck('attendance_date')
            ->map(fn ($d): string => $d->toDateString());

        return view('ai.index', [
            'classes' => $classes,
            'selectedClassId' => $selectedClassId,
            'selectedDate' => $selectedDate,
            'availableDates' => $availableDates,
            'outreachRows' => $outreachTargetRows,
            'students' => $students,
            'recentLogs' => $recentLogs,
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $schoolId = (int) $user->school_id;

        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'attendance_id' => ['nullable', 'integer'],
            'channel' => ['required', Rule::in(['message', 'ai_call'])],
            'attendance_status' => ['required', 'string', 'max:20'],
            'message_content' => ['required', 'string', 'max:1500'],
            'parent_response' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['required', Rule::in(['Sent', 'Answered', 'Callback Requested', 'Voicemail'])],
        ]);

        $student = Student::with(['school', 'schoolClass', 'marks'])->findOrFail((int) $validated['student_id']);
        if ((int) $student->school_id !== $schoolId) {
            abort(403, 'You cannot send AI outreach to students outside your school.');
        }

        if ($user->isTeacher() && ! $user->isAssignedToClass((int) $student->class_id)) {
            abort(403, 'You cannot send AI outreach for a student in an unassigned class.');
        }

        $attendanceId = null;
        if (! empty($validated['attendance_id'])) {
            $attendance = Attendance::forSchool($schoolId)
                ->where('student_id', $student->id)
                ->find((int) $validated['attendance_id']);
            $attendanceId = $attendance?->id;
        }

        $transcript = null;
        if ($validated['channel'] === 'ai_call') {
            $transcript = $this->assistantService->buildCallTranscript(
                student: $student,
                status: (string) $validated['attendance_status'],
                messageContent: (string) $validated['message_content'],
                parentResponse: $validated['parent_response'] ?? null,
            );
        }

        $parentResponse = isset($validated['parent_response']) && trim($validated['parent_response']) !== ''
            ? trim($validated['parent_response'])
            : ($validated['channel'] === 'ai_call'
                ? 'Parent acknowledged the AI attendance & marks update.'
                : 'Message delivered to parent contact.');

        AiOutreachLog::create([
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'attendance_id' => $attendanceId,
            'initiated_by' => $user->id,
            'channel' => $validated['channel'],
            'attendance_status' => $validated['attendance_status'],
            'message_content' => trim($validated['message_content']),
            'call_transcript' => $transcript,
            'parent_response' => $parentResponse,
            'outcome' => $validated['outcome'],
            'responded_at' => now(),
        ]);

        $actionLabel = $validated['channel'] === 'ai_call' ? 'AI voice call & parent response' : 'AI parent message';

        return back()->with('success', "Logged {$actionLabel} for {$student->name} ({$student->parent_name}).");
    }
}
