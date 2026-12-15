<?php

namespace App\Http\Controllers\Principal;

use App\Enums\CorrectionStatus;
use App\Exceptions\AttendanceCorrectionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecideCorrectionRequest;
use App\Models\CorrectionRequest;
use App\Models\SchoolClass;
use App\Services\AttendanceCorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly AttendanceCorrectionService $correctionService,
    ) {}

    public function index(Request $request): View
    {
        $principal = $request->user();
        $schoolId = (int) $principal->school_id;

        $classes = SchoolClass::forSchool($schoolId)->orderBy('name')->get();
        $schoolClassIds = $classes->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if ($selectedClassId !== null && ! in_array($selectedClassId, $schoolClassIds, true)) {
            abort(403, 'You cannot filter requests by a class outside your school.');
        }

        $statusFilter = $request->string('status')->toString();

        $requests = CorrectionRequest::forSchool($schoolId)
            ->with(['student', 'schoolClass', 'teacher', 'attendance', 'decider'])
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($selectedClassId !== null, fn ($q) => $q->where('class_id', $selectedClassId))
            ->when($request->filled('attendance_date'), function ($q) use ($request): void {
                $date = $request->string('attendance_date')->toString();
                $q->whereHas('attendance', fn ($aq) => $aq->whereDate('attendance_date', $date));
            })
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('student', fn ($sq) => $sq->where('name', 'like', $term)->orWhere('admission_number', 'like', $term))
                        ->orWhereHas('teacher', fn ($tq) => $tq->where('name', 'like', $term));
                });
            })
            ->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")
            ->latest('requested_at')
            ->paginate(10)
            ->withQueryString();

        $statusCounts = CorrectionRequest::forSchool($schoolId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pending = (int) ($statusCounts[CorrectionStatus::Pending->value] ?? 0);
        $approved = (int) ($statusCounts[CorrectionStatus::Approved->value] ?? 0);
        $rejected = (int) ($statusCounts[CorrectionStatus::Rejected->value] ?? 0);

        $counts = [
            'All' => $pending + $approved + $rejected,
            'Pending' => $pending,
            'Approved' => $approved,
            'Rejected' => $rejected,
        ];

        return view('principal.requests.index', [
            'requests' => $requests,
            'classes' => $classes,
            'counts' => $counts,
            'statuses' => CorrectionStatus::cases(),
        ]);
    }

    public function show(CorrectionRequest $correctionRequest): View
    {
        Gate::authorize('view', $correctionRequest);

        $correctionRequest->load([
            'school',
            'student',
            'schoolClass',
            'teacher',
            'attendance',
            'decider',
            'decisionLog.decider',
            'decisionLog.requester',
        ]);

        return view('principal.requests.show', [
            'correctionRequest' => $correctionRequest,
        ]);
    }

    public function approve(DecideCorrectionRequest $request, CorrectionRequest $correctionRequest): RedirectResponse
    {
        Gate::authorize('decide', $correctionRequest);

        try {
            $updated = $this->correctionService->approveRequest(
                principal: $request->user(),
                correctionRequest: $correctionRequest,
                decisionReason: $request->validated('decision_reason'),
            );
        } catch (AttendanceCorrectionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('principal.requests.show', $updated)
            ->with('success', "Request #{$updated->id} approved. Attendance updated from {$updated->current_status->value} to {$updated->proposed_status->value}.")
            ->with('decision_animation', 'approved');
    }

    public function reject(DecideCorrectionRequest $request, CorrectionRequest $correctionRequest): RedirectResponse
    {
        Gate::authorize('decide', $correctionRequest);

        try {
            $updated = $this->correctionService->rejectRequest(
                principal: $request->user(),
                correctionRequest: $correctionRequest,
                decisionReason: (string) $request->validated('decision_reason'),
            );
        } catch (AttendanceCorrectionException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage())
                ->withErrors([$exception->field ?? 'decision_reason' => $exception->getMessage()]);
        }

        return redirect()
            ->route('principal.requests.show', $updated)
            ->with('success', "Request #{$updated->id} has been rejected. Original attendance remains {$updated->current_status->value}.")
            ->with('decision_animation', 'rejected');
    }
}
