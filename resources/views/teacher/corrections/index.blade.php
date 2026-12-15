@extends('layouts.app')

@section('title', 'My Correction Requests — EduTrack ERP')
@section('page-title', 'My Correction Request History')
@section('page-subtitle', 'Track approval decisions and principal feedback for your submissions')

@section('topbar-actions')
    <a href="{{ route('teacher.corrections.create') }}" class="btn btn-edu-primary btn-sm edu-btn px-3">
        <i class="bi bi-plus-lg me-1"></i> New Request
    </a>
@endsection

@section('content')
<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('teacher.corrections.index') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="status" class="form-label small fw-semibold">Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">All Statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label for="class_id" class="form-label small fw-semibold">Class</label>
            <select name="class_id" id="class_id" class="form-select">
                <option value="">All Assigned Classes</option>
                @foreach($assignedClasses as $class)
                    <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4">
            <label for="search" class="form-label small fw-semibold">Search Student</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control" placeholder="Student name or admission number...">
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-edu-primary edu-btn flex-grow-1">Filter</button>
            <a href="{{ route('teacher.corrections.index') }}" class="btn btn-light border edu-btn" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<div class="edu-card overflow-hidden">
    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student &amp; Class</th>
                    <th>Attendance Date</th>
                    <th>Status Change</th>
                    <th>Reason</th>
                    <th>Decision &amp; Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $item)
                    <tr>
                        <td class="fw-bold text-muted">#{{ $item->id }}</td>
                        <td>
                            <div class="fw-semibold">{{ $item->student->name }}</div>
                            <div class="text-muted small">{{ $item->schoolClass->name }} · {{ $item->student->admission_number }}</div>
                        </td>
                        <td class="small">
                            <div class="fw-medium">{{ $item->attendance->attendance_date->format('M d, Y') }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Sent {{ $item->requested_at->diffForHumans() }}</div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="edu-badge {{ $item->current_status->badgeClass() }}">{{ $item->current_status->value }}</span>
                                <i class="bi bi-arrow-right small text-muted"></i>
                                <span class="edu-badge {{ $item->proposed_status->badgeClass() }}">{{ $item->proposed_status->value }}</span>
                            </div>
                        </td>
                        <td class="small" style="max-width: 240px;">
                            {{ $item->reason }}
                        </td>
                        <td style="min-width: 210px;">
                            <span class="edu-badge {{ $item->status->badgeClass() }}">
                                <span class="edu-badge-dot"></span>
                                {{ $item->status->value }}
                            </span>
                            @if($item->decided_at)
                                <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                    By {{ $item->decider?->name ?? 'Principal' }} · {{ $item->decided_at->format('M d, H:i') }}
                                </div>
                            @endif
                            @if($item->decision_reason)
                                <div class="mt-1 p-2 rounded-2 bg-light border small text-dark" style="font-size: 0.76rem;">
                                    <strong>Note:</strong> {{ $item->decision_reason }}
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="edu-empty-state">
                            <i class="bi bi-journal-check fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">No correction requests found</div>
                            <p class="text-muted small mb-3">You can submit a new attendance correction request anytime.</p>
                            <a href="{{ route('teacher.corrections.create') }}" class="btn btn-sm btn-edu-primary edu-btn">New Correction Request</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requests->hasPages())
        <div class="p-3 border-top bg-light bg-opacity-50">
            {{ $requests->links() }}
        </div>
    @endif
</div>
@endsection
