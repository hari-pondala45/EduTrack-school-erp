@extends('layouts.app')

@section('title', 'Approval Queue — EduTrack ERP')
@section('page-title', 'Correction Request Management')
@section('page-subtitle', 'Review, approve, or reject attendance corrections for your school')

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('principal.requests.index', request()->except('status', 'page')) }}"
       class="btn btn-sm edu-btn {{ !request('status') ? 'btn-edu-primary' : 'btn-white bg-white border' }}">
        All ({{ $counts['All'] }})
    </a>
    <a href="{{ route('principal.requests.index', array_merge(request()->except('page'), ['status' => 'Pending'])) }}"
       class="btn btn-sm edu-btn {{ request('status') === 'Pending' ? 'btn-warning text-dark fw-semibold' : 'btn-white bg-white border' }}">
        Pending ({{ $counts['Pending'] }})
    </a>
    <a href="{{ route('principal.requests.index', array_merge(request()->except('page'), ['status' => 'Approved'])) }}"
       class="btn btn-sm edu-btn {{ request('status') === 'Approved' ? 'btn-success' : 'btn-white bg-white border' }}">
        Approved ({{ $counts['Approved'] }})
    </a>
    <a href="{{ route('principal.requests.index', array_merge(request()->except('page'), ['status' => 'Rejected'])) }}"
       class="btn btn-sm edu-btn {{ request('status') === 'Rejected' ? 'btn-danger' : 'btn-white bg-white border' }}">
        Rejected ({{ $counts['Rejected'] }})
    </a>
</div>

<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('principal.requests.index') }}" class="row g-3 align-items-end">
        <input type="hidden" name="status" value="{{ request('status') }}">

        <div class="col-md-3">
            <label for="class_id" class="form-label small fw-semibold">Class</label>
            <select name="class_id" id="class_id" class="form-select">
                <option value="">All School Classes</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label for="attendance_date" class="form-label small fw-semibold">Attendance Date</label>
            <input type="date" name="attendance_date" id="attendance_date" value="{{ request('attendance_date') }}" class="form-control">
        </div>

        <div class="col-md-4">
            <label for="search" class="form-label small fw-semibold">Student or Teacher</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control" placeholder="Search student, ID, or teacher...">
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-edu-primary edu-btn flex-grow-1">Filter</button>
            <a href="{{ route('principal.requests.index') }}" class="btn btn-light border edu-btn" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<div class="edu-card overflow-hidden">
    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Teacher</th>
                    <th>Student &amp; Class</th>
                    <th>Attendance Date</th>
                    <th>Current vs Proposed</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                    <tr>
                        <td class="fw-bold text-muted">#{{ $req->id }}</td>
                        <td>
                            <div class="fw-semibold small">{{ $req->teacher->name }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $req->requested_at->format('M d, H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold small">{{ $req->student->name }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $req->schoolClass->name }}</div>
                        </td>
                        <td class="small fw-medium">{{ $req->attendance->attendance_date->format('M d, Y') }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="edu-badge {{ $req->current_status->badgeClass() }}">{{ $req->current_status->value }}</span>
                                <i class="bi bi-arrow-right small text-muted"></i>
                                <span class="edu-badge {{ $req->proposed_status->badgeClass() }}">{{ $req->proposed_status->value }}</span>
                            </div>
                        </td>
                        <td class="small" style="max-width: 210px;">
                            {{ Str::limit($req->reason, 65) }}
                        </td>
                        <td>
                            <span class="edu-badge {{ $req->status->badgeClass() }}">
                                <span class="edu-badge-dot"></span>
                                {{ $req->status->value }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('principal.requests.show', $req) }}" class="btn btn-sm {{ $req->isPending() ? 'btn-edu-primary' : 'btn-light border' }} edu-btn">
                                {{ $req->isPending() ? 'Review & Decide' : 'View Details' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="edu-empty-state">
                            <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">No correction requests found</div>
                            <p class="text-muted small mb-0">Adjust your filters or check back when teachers submit new requests.</p>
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
