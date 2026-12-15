@extends('layouts.app')

@section('title', 'Daily Attendance Monitor — EduTrack ERP')
@section('page-title', 'School Daily Attendance Monitor')
@section('page-subtitle', 'Click Present, Absent, or Late cards to inspect student lists & launch AI parent outreach')

@section('topbar-actions')
    <a href="{{ route('ai.index', ['attendance_date' => $selectedDate, 'class_id' => $selectedClassId]) }}" class="btn btn-edu-primary btn-sm edu-btn px-3">
        <i class="bi bi-robot me-1"></i> AI Outreach &amp; Calls
    </a>
@endsection

@section('content')
<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('principal.attendance.index') }}" class="row g-3 align-items-end">
        <input type="hidden" name="status" value="{{ $selectedStatus }}">

        <div class="col-md-3">
            <label for="attendance_date" class="form-label small fw-semibold">Attendance Date</label>
            <input type="date" name="attendance_date" id="attendance_date" value="{{ $selectedDate }}" class="form-control">
            @if($availableDates->isNotEmpty())
                <div class="form-text small">
                    Latest:
                    @foreach($availableDates->take(3) as $d)
                        <a href="{{ route('principal.attendance.index', array_merge(request()->except('page'), ['attendance_date' => $d])) }}" class="me-2 text-decoration-none">
                            {{ \Carbon\Carbon::parse($d)->format('M d') }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-md-3">
            <label for="class_id" class="form-label small fw-semibold">Class Filter</label>
            <select name="class_id" id="class_id" class="form-select">
                <option value="">All School Classes</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) $selectedClassId === (string) $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4">
            <label for="search" class="form-label small fw-semibold">Search Student</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control" placeholder="Student name or admission number...">
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-edu-primary edu-btn flex-grow-1">Apply</button>
            <a href="{{ route('principal.attendance.index') }}" class="btn btn-light border edu-btn" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<!-- Clickable Status Cards -->
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('principal.attendance.index', ['attendance_date' => $selectedDate, 'class_id' => $selectedClassId]) }}"
           class="edu-stat-card edu-clickable-card {{ !$selectedStatus ? 'active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="text-muted small fw-semibold">Total Marked</div>
                    <div class="fs-2 fw-bold mt-1" data-countup="{{ $counts['All'] }}">{{ $counts['All'] }}</div>
                </div>
                <div class="edu-stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
            <div class="small text-primary fw-medium">Click to show all</div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('principal.attendance.index', ['attendance_date' => $selectedDate, 'class_id' => $selectedClassId, 'status' => 'Present']) }}"
           class="edu-stat-card edu-clickable-card {{ $selectedStatus === 'Present' ? 'active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="text-muted small fw-semibold">Present</div>
                    <div class="fs-2 fw-bold mt-1 text-success" data-countup="{{ $counts['Present'] }}">{{ $counts['Present'] }}</div>
                </div>
                <div class="edu-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
            <div class="small text-success fw-medium">Click to list Present students</div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('principal.attendance.index', ['attendance_date' => $selectedDate, 'class_id' => $selectedClassId, 'status' => 'Absent']) }}"
           class="edu-stat-card edu-clickable-card {{ $selectedStatus === 'Absent' ? 'active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="text-muted small fw-semibold">Absent</div>
                    <div class="fs-2 fw-bold mt-1 text-danger" data-countup="{{ $counts['Absent'] }}">{{ $counts['Absent'] }}</div>
                </div>
                <div class="edu-stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-person-x-fill"></i>
                </div>
            </div>
            <div class="small text-danger fw-medium">Click to list Absent students</div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('principal.attendance.index', ['attendance_date' => $selectedDate, 'class_id' => $selectedClassId, 'status' => 'Late']) }}"
           class="edu-stat-card edu-clickable-card {{ $selectedStatus === 'Late' ? 'active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="text-muted small fw-semibold">Late</div>
                    <div class="fs-2 fw-bold mt-1 text-warning" data-countup="{{ $counts['Late'] }}">{{ $counts['Late'] }}</div>
                </div>
                <div class="edu-stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-alarm-fill"></i>
                </div>
            </div>
            <div class="small text-warning fw-medium">Click to list Late students</div>
        </a>
    </div>
</div>

<div class="edu-card overflow-hidden">
    <div class="p-4 pb-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">
                {{ $selectedStatus ? $selectedStatus . ' Students' : 'All Attendance Records' }} — {{ \Carbon\Carbon::parse($selectedDate)->format('M d, Y') }}
            </h2>
            <small class="text-muted">Showing school-scoped attendance with academic average and parent contact</small>
        </div>
        @if($selectedStatus)
            <a href="{{ route('principal.attendance.index', ['attendance_date' => $selectedDate, 'class_id' => $selectedClassId]) }}" class="btn btn-sm btn-light border edu-btn">
                Show All Statuses
            </a>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Status</th>
                    <th>Marks Avg</th>
                    <th>Parent Contact</th>
                    <th>Last AI Outreach</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                    @php
                        $student = $record->student;
                        $lastOutreach = $student->outreachLogs->first();
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="edu-avatar">{{ strtoupper(substr($student->name, 0, 2)) }}</div>
                                <div>
                                    <div class="fw-semibold">{{ $student->name }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 0.72rem;">{{ $student->admission_number }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="small">{{ $record->schoolClass->name }}</td>
                        <td>
                            <span class="edu-badge {{ $record->status->badgeClass() }}">
                                <span class="edu-badge-dot"></span>
                                {{ $record->status->value }}
                            </span>
                        </td>
                        <td class="small fw-semibold">{{ $student->averageMarksPercentage() }}%</td>
                        <td class="small">
                            <div class="fw-medium">{{ $student->parent_name ?? 'Guardian' }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $student->parent_phone ?? '—' }}</div>
                        </td>
                        <td class="small">
                            @if($lastOutreach)
                                <span class="badge text-bg-light border">{{ $lastOutreach->channel === 'ai_call' ? 'AI Call' : 'AI Msg' }} · {{ $lastOutreach->outcome }}</span>
                                @if($lastOutreach->parent_response)
                                    <div class="text-muted text-truncate" style="max-width: 190px; font-size: 0.73rem;" title="{{ $lastOutreach->parent_response }}">
                                        {{ $lastOutreach->parent_response }}
                                    </div>
                                @endif
                            @else
                                <span class="text-muted">No outreach yet</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('ai.index', ['attendance_date' => $selectedDate, 'class_id' => $record->class_id, 'status' => $record->status->value]) }}" class="btn btn-sm btn-outline-primary edu-btn">
                                <i class="bi bi-telephone-outbound me-1"></i> AI Notify / Call
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="edu-empty-state">
                            <i class="bi bi-calendar-check fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">No records found for this date &amp; filter</div>
                            <p class="text-muted small mb-0">Try choosing one of the recent dates above.</p>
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
