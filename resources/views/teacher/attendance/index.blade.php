@extends('layouts.app')

@section('title', 'Class Attendance — EduTrack ERP')
@section('page-title', 'Class Attendance Records')
@section('page-subtitle', 'View students and daily attendance for your assigned classes')

@section('topbar-actions')
    <div class="d-flex gap-2">
        <a href="{{ route('teacher.attendance.mark') }}" class="btn btn-light border btn-sm edu-btn px-3">
            <i class="bi bi-check2-square me-1"></i> Mark Daily Attendance
        </a>
        <a href="{{ route('teacher.corrections.create') }}" class="btn btn-edu-primary btn-sm edu-btn px-3">
            <i class="bi bi-pencil-square me-1"></i> Submit Correction
        </a>
    </div>
@endsection

@section('content')
<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('teacher.attendance.index') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="filter_class" class="form-label small fw-semibold">Assigned Class</label>
            <select name="class_id" id="filter_class" class="form-select">
                <option value="">All Assigned Classes</option>
                @foreach($assignedClasses as $class)
                    <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label for="filter_date" class="form-label small fw-semibold">Attendance Date</label>
            <select name="attendance_date" id="filter_date" class="form-select">
                <option value="">All Dates</option>
                @foreach($availableDates as $date)
                    <option value="{{ $date }}" @selected(request('attendance_date') === $date)>
                        {{ \Carbon\Carbon::parse($date)->format('M d, Y') }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <label for="filter_status" class="form-label small fw-semibold">Status</label>
            <select name="status" id="filter_status" class="form-select">
                <option value="">All Statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                        {{ $status->value }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <label for="filter_search" class="form-label small fw-semibold">Student</label>
            <input type="text" name="search" id="filter_search" value="{{ request('search') }}" class="form-control" placeholder="Name or ID...">
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-edu-primary edu-btn flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="{{ route('teacher.attendance.index') }}" class="btn btn-light border edu-btn" title="Reset filters">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<div class="edu-card overflow-hidden">
    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Admission No.</th>
                    <th>Class</th>
                    <th>Attendance Date</th>
                    <th>Current Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                    @php
                        $hasPending = $record->correctionRequests->isNotEmpty();
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="edu-avatar">{{ strtoupper(substr($record->student->name, 0, 2)) }}</div>
                                <span class="fw-semibold">{{ $record->student->name }}</span>
                            </div>
                        </td>
                        <td><span class="badge text-bg-light border font-monospace">{{ $record->student->admission_number }}</span></td>
                        <td class="small">{{ $record->schoolClass->name }}</td>
                        <td class="small fw-medium">{{ $record->attendance_date->format('D, M d, Y') }}</td>
                        <td>
                            <span class="edu-badge {{ $record->status->badgeClass() }}">
                                <span class="edu-badge-dot"></span>
                                {{ $record->status->value }}
                            </span>
                        </td>
                        <td class="text-end">
                            @if($hasPending)
                                <span class="badge rounded-pill bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2">
                                    <i class="bi bi-hourglass-split me-1"></i> Pending Review
                                </span>
                            @else
                                <a href="{{ route('teacher.corrections.create', ['attendance_id' => $record->id]) }}" class="btn btn-sm btn-outline-primary edu-btn">
                                    <i class="bi bi-pencil-square me-1"></i> Request Correction
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="edu-empty-state">
                            <i class="bi bi-calendar-x fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">No attendance records match your filters</div>
                            <p class="text-muted small mb-3">Try clearing one or more filter selections.</p>
                            <a href="{{ route('teacher.attendance.index') }}" class="btn btn-sm btn-light border edu-btn">Reset Filters</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($records->hasPages())
        <div class="p-3 border-top bg-light bg-opacity-50">
            {{ $records->links() }}
        </div>
    @endif
</div>
@endsection
