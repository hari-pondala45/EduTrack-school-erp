<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\Student;
use App\Models\User;

class AiSchoolAssistantService
{
    public function buildMessageDraft(Student $student, string $status, string $date): string
    {
        $parent = $student->parent_name ?: 'Parent/Guardian';
        $schoolName = $student->school->name;
        $className = $student->schoolClass->name;
        $avg = $student->averageMarksPercentage();

        return match ($status) {
            'Absent' => "Dear {$parent}, this is an automated EduTrack update from {$schoolName}. {$student->name} ({$className}) was marked Absent on {$date}. Current Mid-Term marks average: {$avg}%. Please reply or let our AI desk know if everything is fine.",
            'Late' => "Dear {$parent}, {$student->name} ({$className}) arrived Late on {$date} at {$schoolName}. Current academic average: {$avg}%. Thank you for noting.",
            default => "Dear {$parent}, good news from {$schoolName}! {$student->name} ({$className}) is Present on {$date} with an academic average of {$avg}%.",
        };
    }

    public function buildCallTranscript(
        Student $student,
        string $status,
        string $messageContent,
        ?string $parentResponse,
    ): string {
        $parent = $student->parent_name ?: 'Parent';
        $schoolName = $student->school->name;
        $avg = $student->averageMarksPercentage();
        $reply = trim((string) $parentResponse) !== ''
            ? trim((string) $parentResponse)
            : 'Thank you for informing me, I will follow up right away.';

        return implode("\n", [
            "AI Agent: Hello {$parent}, this is the EduTrack AI Assistant calling from {$schoolName}.",
            "AI Agent: {$messageContent}",
            "AI Agent: For your reference, {$student->name}'s Mid-Term marks average is {$avg}%.",
            "Parent ({$parent}): {$reply}",
            'AI Agent: Thank you. I have logged your response for the teacher and principal.',
        ]);
    }

    /**
     * Answer natural-language text or voice queries strictly within the user's school/class scope.
     *
     * @return array{reply: string, speak_text: string, cards: array<int, array<string, mixed>>}
     */
    public function answerQuery(User $user, string $queryText): array
    {
        $clean = trim($queryText);
        $lower = mb_strtolower($clean);
        $schoolId = (int) $user->school_id;

        $studentQuery = Student::forSchool($schoolId)
            ->with([
                'schoolClass',
                'marks',
                'attendances' => fn ($q) => $q->orderByDesc('attendance_date'),
                'outreachLogs' => fn ($q) => $q->latest()->limit(2),
            ]);

        if ($user->isTeacher()) {
            $assignedClassIds = $user->assignedClasses()
                ->where('classes.school_id', $schoolId)
                ->pluck('classes.id');
            $studentQuery->whereIn('class_id', $assignedClassIds);
        }

        $scopedStudents = $studentQuery->orderBy('name')->get();

        // 1. Direct Student Match (name or admission number)
        $matchedStudents = $scopedStudents->filter(function (Student $student) use ($lower): bool {
            $nameLower = mb_strtolower($student->name);
            $admLower = mb_strtolower($student->admission_number);

            if (str_contains($lower, $nameLower) || str_contains($lower, $admLower)) {
                return true;
            }

            $parts = preg_split('/\s+/', $nameLower) ?: [];
            foreach ($parts as $part) {
                if (mb_strlen($part) >= 3 && preg_match('/\b'.preg_quote($part, '/').'\b/u', $lower) === 1) {
                    return true;
                }
            }

            return false;
        })->values();

        if ($matchedStudents->isNotEmpty()) {
            $cards = $matchedStudents->take(3)->map(fn (Student $s): array => $this->formatStudentCard($s))->all();
            $first = $cards[0];
            $speak = "{$first['name']} in {$first['class']}. Latest attendance is {$first['latest_status']} on {$first['latest_date']}. Present {$first['present_count']} times, Absent {$first['absent_count']}, Late {$first['late_count']}. Mid-Term marks average is {$first['marks_average']} percent.";

            return [
                'reply' => $matchedStudents->count() === 1
                    ? "Here are the verified attendance, marks, and parent details for {$first['name']}:"
                    : 'Found '.$matchedStudents->count().' matching students in your scope:',
                'speak_text' => $speak,
                'cards' => $cards,
            ];
        }

        // 2. Absent / Late query
        if (str_contains($lower, 'absent') || str_contains($lower, 'late') || str_contains($lower, 'missing')) {
            $targetStatus = str_contains($lower, 'late') ? AttendanceStatus::Late : AttendanceStatus::Absent;
            $today = now()->toDateString();

            $latestDate = Attendance::forSchool($schoolId)
                ->whereIn('student_id', $scopedStudents->pluck('id'))
                ->when(str_contains($lower, 'today'), fn ($q) => $q->whereDate('attendance_date', $today))
                ->max('attendance_date') ?? $today;

            $matches = Attendance::forSchool($schoolId)
                ->whereIn('student_id', $scopedStudents->pluck('id'))
                ->whereDate('attendance_date', $latestDate)
                ->where('status', $targetStatus)
                ->with(['student.schoolClass', 'student.marks', 'student.attendances', 'student.outreachLogs'])
                ->get();

            if ($matches->isEmpty()) {
                $msg = "No students are marked {$targetStatus->value} on {$latestDate} within your authorized scope.";

                return ['reply' => $msg, 'speak_text' => $msg, 'cards' => []];
            }

            $cards = $matches->take(6)->map(fn (Attendance $a): array => $this->formatStudentCard($a->student))->all();
            $names = $matches->pluck('student.name')->implode(', ');
            $msg = "{$matches->count()} student(s) marked {$targetStatus->value} on {$latestDate}: {$names}.";

            return ['reply' => $msg, 'speak_text' => $msg, 'cards' => $cards];
        }

        // 3. Pending Correction Requests query
        if (str_contains($lower, 'pending') || str_contains($lower, 'request') || str_contains($lower, 'approval')) {
            $reqQuery = CorrectionRequest::forSchool($schoolId)
                ->where('status', CorrectionStatus::Pending)
                ->with(['student.schoolClass', 'student.marks', 'student.attendances', 'student.outreachLogs']);

            if ($user->isTeacher()) {
                $reqQuery->where('teacher_id', $user->id);
            }

            $pending = $reqQuery->latest('requested_at')->get();
            if ($pending->isEmpty()) {
                $msg = 'There are zero pending attendance correction requests in your scope right now.';

                return ['reply' => $msg, 'speak_text' => $msg, 'cards' => []];
            }

            $cards = $pending->take(4)->map(fn (CorrectionRequest $r): array => $this->formatStudentCard($r->student, $r))->all();
            $msg = "Found {$pending->count()} pending correction request(s) awaiting review.";

            return ['reply' => $msg, 'speak_text' => $msg, 'cards' => $cards];
        }

        // 4. Generic Marks / Overview query (only when not asking for a specific unmatched student)
        $isGenericOverview = in_array($lower, ['show attendance marks', 'attendance marks', 'marks overview', 'marks summary', 'show marks', 'all students', 'students'], true)
            || (str_contains($lower, 'summary') || str_contains($lower, 'overview'));

        if ($isGenericOverview) {
            if ($scopedStudents->isEmpty()) {
                $msg = 'No students are assigned to your scope.';

                return ['reply' => $msg, 'speak_text' => $msg, 'cards' => []];
            }

            $cards = $scopedStudents->take(4)->map(fn (Student $s): array => $this->formatStudentCard($s))->all();
            $msg = 'Showing student attendance & Mid-Term marks snapshot (say a student name like "Give me '.$scopedStudents->first()->name.' details" for a specific profile):';

            return [
                'reply' => $msg,
                'speak_text' => "Showing {$scopedStudents->count()} students in your authorized scope. Say a student's name for full marks and attendance details.",
                'cards' => $cards,
            ];
        }

        if (str_contains($lower, 'detail') || str_contains($lower, 'student') || str_contains($lower, 'mark') || str_contains($lower, 'give me')) {
            $msg = 'No matching student was found within your authorized classes or school.';

            return ['reply' => $msg, 'speak_text' => $msg, 'cards' => []];
        }

        $help = 'Try asking by voice or text: "Give me Ravi Kumar details", "Who is absent today?", "Show pending requests", or "Show attendance marks".';

        return [
            'reply' => $help,
            'speak_text' => $help,
            'cards' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatStudentCard(Student $student, ?CorrectionRequest $pendingReq = null): array
    {
        $latest = $student->attendances->first();
        $presentCount = $student->attendances->where('status', AttendanceStatus::Present)->count();
        $absentCount = $student->attendances->where('status', AttendanceStatus::Absent)->count();
        $lateCount = $student->attendances->where('status', AttendanceStatus::Late)->count();
        $total = $student->attendances->count();
        $attPct = $total > 0 ? round((($presentCount + $lateCount) / $total) * 100, 1) : 0.0;

        $marksList = $student->marks->map(fn ($m): array => [
            'subject' => $m->subject,
            'score' => "{$m->marks_obtained}/{$m->max_marks}",
        ])->values()->all();

        $lastOutreach = $student->outreachLogs->first();

        return [
            'id' => $student->id,
            'name' => $student->name,
            'admission_number' => $student->admission_number,
            'class' => $student->schoolClass->name,
            'parent_name' => $student->parent_name ?? 'Guardian',
            'parent_phone' => $student->parent_phone ?? 'Not listed',
            'latest_status' => $latest?->status?->value ?? 'Not marked',
            'latest_date' => $latest?->attendance_date?->format('M d, Y') ?? 'N/A',
            'present_count' => $presentCount,
            'absent_count' => $absentCount,
            'late_count' => $lateCount,
            'attendance_rate' => $attPct,
            'marks_average' => $student->averageMarksPercentage(),
            'marks' => $marksList,
            'last_outreach' => $lastOutreach ? [
                'channel' => $lastOutreach->channel,
                'outcome' => $lastOutreach->outcome,
                'response' => $lastOutreach->parent_response,
            ] : null,
            'pending_request' => $pendingReq ? "#{$pendingReq->id} ({$pendingReq->current_status->value} → {$pendingReq->proposed_status->value})" : null,
        ];
    }
}
