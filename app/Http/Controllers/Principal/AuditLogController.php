<?php

namespace App\Http\Controllers\Principal;

use App\Enums\DecisionType;
use App\Http\Controllers\Controller;
use App\Models\DecisionLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $principal = $request->user();
        $schoolId = (int) $principal->school_id;

        $logs = DecisionLog::forSchool($schoolId)
            ->with([
                'correctionRequest.student',
                'correctionRequest.schoolClass',
                'correctionRequest.attendance',
                'requester',
                'decider',
            ])
            ->when($request->filled('decision'), fn ($q) => $q->where('decision', $request->string('decision')->toString()))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->string('date')->toString()))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('correctionRequest.student', fn ($sq) => $sq->where('name', 'like', $term)->orWhere('admission_number', 'like', $term))
                        ->orWhereHas('requester', fn ($rq) => $rq->where('name', 'like', $term))
                        ->orWhereHas('decider', fn ($dq) => $dq->where('name', 'like', $term));
                });
            })
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('principal.audit.index', [
            'logs' => $logs,
            'decisions' => DecisionType::cases(),
        ]);
    }
}
