@extends('layouts.app')

@section('title', 'Teacher Dashboard — EduTrack ERP')
@section('page-title', 'Teacher Dashboard')
@section('page-subtitle', 'Assigned classes, daily attendance insights & correction tracking')

@section('topbar-actions')
    <a href="{{ route('teacher.corrections.create') }}" class="btn btn-edu-primary btn-sm edu-btn px-3">
        <i class="bi bi-plus-lg me-1"></i> New Correction Request
    </a>
@endsection

@section('content')
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.03s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Assigned Students</div>
                    <div class="fs-2 fw-bold mt-1" data-countup="{{ $totalStudents }}">{{ $totalStudents }}</div>
                </div>
                <div class="edu-stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
            <div class="small text-muted">Across {{ $assignedClasses->count() }} assigned {{ Str::plural('class', $assignedClasses->count()) }}</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.08s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Attendance Records</div>
                    <div class="fs-2 fw-bold mt-1" data-countup="{{ $totalAttendanceRecords }}">{{ $totalAttendanceRecords }}</div>
                </div>
                <div class="edu-stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-calendar2-check-fill"></i>
                </div>
            </div>
            <div class="small text-muted">
                Today: <span class="text-success fw-semibold">{{ $todayBreakdown['Present'] }}P</span> ·
                <span class="text-danger fw-semibold">{{ $todayBreakdown['Absent'] }}A</span> ·
                <span class="text-warning fw-semibold">{{ $todayBreakdown['Late'] }}L</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.13s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Pending Requests</div>
                    <div class="fs-2 fw-bold mt-1 text-warning" data-countup="{{ $pendingRequests }}">{{ $pendingRequests }}</div>
                </div>
                <div class="edu-stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
            <div class="small text-muted">Awaiting principal review</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.18s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Approved / Rejected</div>
                    <div class="fs-2 fw-bold mt-1">
                        <span class="text-success" data-countup="{{ $approvedRequests }}">{{ $approvedRequests }}</span>
                        <span class="text-muted fs-5">/</span>
                        <span class="text-danger" data-countup="{{ $rejectedRequests }}">{{ $rejectedRequests }}</span>
                    </div>
                </div>
                <div class="edu-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check2-circle"></i>
                </div>
            </div>
            <div class="small text-muted">Processed correction outcomes</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Assigned Classes & Attendance Chart -->
    <div class="col-lg-5">
        <div class="edu-card edu-card-lift p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Attendance Distribution</h2>
                    <small class="text-muted">Your assigned class records</small>
                </div>
                <a href="{{ route('teacher.attendance.index') }}" class="btn btn-sm btn-light border edu-btn">View Roster</a>
            </div>
            <div style="height: 210px;" class="mb-3">
                <canvas id="teacherAttendanceChart"></canvas>
            </div>
            <hr>
            <h3 class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.05em;">Assigned Classes</h3>
            @forelse($assignedClasses as $class)
                <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light border mb-2">
                    <div>
                        <div class="fw-semibold small">{{ $class->name }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;">Academic Year {{ $class->academic_year }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge text-bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                            {{ $class->students_count }} Students
                        </span>
                        <a href="{{ route('teacher.attendance.index', ['class_id' => $class->id]) }}" class="btn btn-sm btn-white border edu-btn">
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-muted small">No classes assigned yet.</div>
            @endforelse
        </div>
    </div>

    <!-- Recent Correction Requests Activity -->
    <div class="col-lg-7">
        <div class="edu-card edu-card-lift h-100 d-flex flex-column">
            <div class="p-4 pb-3 d-flex align-items-center justify-content-between border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0">Recent Correction Activity</h2>
                    <small class="text-muted">Latest submissions and principal decisions</small>
                </div>
                <a href="{{ route('teacher.corrections.index') }}" class="btn btn-sm btn-light border edu-btn">All History</a>
            </div>

            <div class="table-responsive flex-1">
                <table class="table edu-table mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Date</th>
                            <th>Change</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentRequests as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="edu-avatar">{{ strtoupper(substr($item->student->name, 0, 2)) }}</div>
                                        <div>
                                            <div class="fw-semibold small">{{ $item->student->name }}</div>
                                            <div class="text-muted" style="font-size: 0.74rem;">{{ $item->schoolClass->name }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small">{{ $item->attendance->attendance_date->format('M d, Y') }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="edu-badge {{ $item->current_status->badgeClass() }}">{{ $item->current_status->value }}</span>
                                        <i class="bi bi-arrow-right small text-muted"></i>
                                        <span class="edu-badge {{ $item->proposed_status->badgeClass() }}">{{ $item->proposed_status->value }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="edu-badge {{ $item->status->badgeClass() }}">
                                        <span class="edu-badge-dot"></span>
                                        {{ $item->status->value }}
                                    </span>
                                    @if($item->decision_reason)
                                        <div class="text-muted mt-1" style="font-size: 0.73rem;" title="{{ $item->decision_reason }}">
                                            {{ Str::limit($item->decision_reason, 42) }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="edu-empty-state">
                                    <i class="bi bi-inbox fs-2 text-muted d-block mb-2"></i>
                                    <div class="fw-semibold">No correction requests yet</div>
                                    <p class="text-muted small mb-3">Submit a correction request when an attendance entry needs review.</p>
                                    <a href="{{ route('teacher.corrections.create') }}" class="btn btn-sm btn-edu-primary edu-btn">Submit First Request</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('charts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('teacherAttendanceChart');
    if (!ctx || typeof Chart === 'undefined') return;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [
                    {{ $overallBreakdown['Present'] }},
                    {{ $overallBreakdown['Absent'] }},
                    {{ $overallBreakdown['Late'] }}
                ],
                backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                borderWidth: 0,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 16 }
                }
            }
        }
    });
});
</script>
@endpush
