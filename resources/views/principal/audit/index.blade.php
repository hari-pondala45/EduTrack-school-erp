@extends('layouts.app')

@section('title', 'Audit History — EduTrack ERP')
@section('page-title', 'Immutable Audit History')
@section('page-subtitle', 'Permanent decision log for all attendance correction approvals and rejections')

@section('content')
<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('principal.audit.index') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="decision" class="form-label small fw-semibold">Decision Type</label>
            <select name="decision" id="decision" class="form-select">
                <option value="">All Decisions</option>
                @foreach($decisions as $decision)
                    <option value="{{ $decision->value }}" @selected(request('decision') === $decision->value)>{{ $decision->value }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label for="date" class="form-label small fw-semibold">Decision Date</label>
            <input type="date" name="date" id="date" value="{{ request('date') }}" class="form-control">
        </div>

        <div class="col-md-4">
            <label for="search" class="form-label small fw-semibold">Search</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control" placeholder="Student, teacher, or principal...">
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-edu-primary edu-btn flex-grow-1">Filter</button>
            <a href="{{ route('principal.audit.index') }}" class="btn btn-light border edu-btn" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<div class="edu-card overflow-hidden">
    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>Log ID</th>
                    <th>Request</th>
                    <th>Student &amp; Class</th>
                    <th>Requested By</th>
                    <th>Decided By</th>
                    <th>Status Trail</th>
                    <th>Decision &amp; Reason</th>
                    <th>Timestamps</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="font-monospace small fw-bold">#{{ $log->id }}</td>
                        <td>
                            <a href="{{ route('principal.requests.show', $log->correction_request_id) }}" class="text-decoration-none fw-semibold">
                                Req #{{ $log->correction_request_id }}
                            </a>
                        </td>
                        <td>
                            <div class="fw-semibold small">{{ $log->correctionRequest->student->name }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">
                                {{ $log->correctionRequest->schoolClass->name }} ·
                                {{ $log->correctionRequest->attendance->attendance_date->format('M d, Y') }}
                            </div>
                        </td>
                        <td class="small">{{ $log->requester->name }}</td>
                        <td class="small fw-medium">{{ $log->decider->name }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="edu-badge {{ $log->old_status->badgeClass() }}">{{ $log->old_status->value }}</span>
                                <i class="bi bi-arrow-right small text-muted"></i>
                                <span class="edu-badge {{ $log->final_status->badgeClass() }}">{{ $log->final_status->value }}</span>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.71rem;">
                                Proposed: {{ $log->proposed_status->value }}
                            </div>
                        </td>
                        <td style="max-width: 240px;">
                            <span class="edu-badge {{ $log->decision->badgeClass() }}">
                                <span class="edu-badge-dot"></span>
                                {{ $log->decision->value }}
                            </span>
                            @if($log->reason)
                                <div class="small text-muted mt-1">{{ $log->reason }}</div>
                            @endif
                        </td>
                        <td class="small text-muted">
                            <div>Req: {{ $log->correctionRequest->requested_at->format('M d, H:i') }}</div>
                            <div>Dec: {{ $log->created_at->format('M d, H:i') }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="edu-empty-state">
                            <i class="bi bi-shield-check fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">No audit records match your filter</div>
                            <p class="text-muted small mb-0">Audit logs are created automatically whenever a correction request is approved or rejected.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="p-3 border-top bg-light bg-opacity-50">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
