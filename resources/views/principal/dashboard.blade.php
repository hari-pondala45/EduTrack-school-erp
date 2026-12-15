@extends('layouts.app')

@section('title', 'Principal Dashboard — EduTrack ERP')
@section('page-title', 'Principal Governance Dashboard')
@section('page-subtitle', 'School-wide attendance correction overview, approval queue & audit metrics')

@section('topbar-actions')
    <div class="d-flex gap-2">
        <a href="{{ route('principal.attendance.index') }}" class="btn btn-light border btn-sm edu-btn px-3">
            <i class="bi bi-calendar2-week me-1"></i> Today's Attendance
        </a>
        <a href="{{ route('principal.requests.index', ['status' => 'Pending']) }}" class="btn btn-edu-primary btn-sm edu-btn px-3">
            <i class="bi bi-inboxes me-1"></i> Review Pending ({{ $pendingCount }})
        </a>
    </div>
@endsection

@section('content')
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.03s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Pending Requests</div>
                    <div class="fs-2 fw-bold mt-1 text-warning" data-countup="{{ $pendingCount }}">{{ $pendingCount }}</div>
                </div>
                <div class="edu-stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-hourglass-top"></i>
                </div>
            </div>
            <div class="small text-muted">Awaiting your final decision</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.08s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Approved Requests</div>
                    <div class="fs-2 fw-bold mt-1 text-success" data-countup="{{ $approvedCount }}">{{ $approvedCount }}</div>
                </div>
                <div class="edu-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
            <div class="small text-muted">Attendance records updated</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.13s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Rejected Requests</div>
                    <div class="fs-2 fw-bold mt-1 text-danger" data-countup="{{ $rejectedCount }}">{{ $rejectedCount }}</div>
                </div>
                <div class="edu-stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-x-circle-fill"></i>
                </div>
            </div>
            <div class="small text-muted">Original attendance preserved</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="edu-stat-card" style="animation-delay: 0.18s;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold">Total Requests</div>
                    <div class="fs-2 fw-bold mt-1 text-primary" data-countup="{{ $totalRequests }}">{{ $totalRequests }}</div>
                </div>
                <div class="edu-stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-layers-fill"></i>
                </div>
            </div>
            <div class="small text-muted">{{ $totalClasses }} classes · {{ $totalStudents }} students</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="edu-card edu-card-lift p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Request Outcomes &amp; Attendance</h2>
                    <small class="text-muted">{{ $school->name }} analytics</small>
                </div>
                <a href="{{ route('principal.audit.index') }}" class="btn btn-sm btn-light border edu-btn">Audit Log</a>
            </div>
            <div style="height: 245px;">
                <canvas id="principalOverviewChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="edu-card edu-card-lift h-100 d-flex flex-column">
            <div class="p-4 pb-3 d-flex align-items-center justify-content-between border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0">Pending Approval Queue</h2>
                    <small class="text-muted">Oldest awaiting requests prioritized</small>
                </div>
                <a href="{{ route('principal.requests.index', ['status' => 'Pending']) }}" class="btn btn-sm btn-light border edu-btn">Open Queue</a>
            </div>
            <div class="table-responsive flex-1">
                <table class="table edu-table mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Teacher</th>
                            <th>Change</th>
                            <th class="text-end">Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingQueue as $req)
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $req->student->name }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $req->schoolClass->name }} · {{ $req->attendance->attendance_date->format('M d') }}
                                    </div>
                                </td>
                                <td class="small">{{ $req->teacher->name }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="edu-badge {{ $req->current_status->badgeClass() }}">{{ $req->current_status->value }}</span>
                                        <i class="bi bi-arrow-right small text-muted"></i>
                                        <span class="edu-badge {{ $req->proposed_status->badgeClass() }}">{{ $req->proposed_status->value }}</span>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('principal.requests.show', $req) }}" class="btn btn-sm btn-edu-primary edu-btn">
                                        Decide
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="edu-empty-state">
                                    <i class="bi bi-check2-all fs-2 text-success d-block mb-2"></i>
                                    <div class="fw-semibold">Queue is clear!</div>
                                    <p class="text-muted small mb-0">No pending attendance correction requests for your school.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="edu-card overflow-hidden">
    <div class="p-4 pb-3 d-flex align-items-center justify-content-between border-bottom">
        <div>
            <h2 class="h6 fw-bold mb-0">Recent Audited Decisions</h2>
            <small class="text-muted">Immutable decision trail for {{ $school->name }}</small>
        </div>
        <a href="{{ route('principal.audit.index') }}" class="btn btn-sm btn-light border edu-btn">Full Audit History</a>
    </div>
    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>Request</th>
                    <th>Student</th>
                    <th>Requested By</th>
                    <th>Transition</th>
                    <th>Decision</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentDecisions as $log)
                    <tr>
                        <td class="fw-semibold text-muted">#{{ $log->correction_request_id }}</td>
                        <td>
                            <div class="fw-semibold small">{{ $log->correctionRequest->student->name }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $log->correctionRequest->schoolClass->name }}</div>
                        </td>
                        <td class="small">{{ $log->requester->name }}</td>
                        <td>
                            <span class="edu-badge {{ $log->old_status->badgeClass() }}">{{ $log->old_status->value }}</span>
                            <i class="bi bi-arrow-right small mx-1 text-muted"></i>
                            <span class="edu-badge {{ $log->final_status->badgeClass() }}">{{ $log->final_status->value }}</span>
                        </td>
                        <td>
                            <span class="edu-badge {{ $log->decision->badgeClass() }}">
                                <span class="edu-badge-dot"></span>
                                {{ $log->decision->value }}
                            </span>
                        </td>
                        <td class="small text-muted">{{ $log->created_at->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="edu-empty-state">No audited decisions recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('charts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('principalOverviewChart');
    if (!ctx || typeof Chart === 'undefined') return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Pending', 'Approved', 'Rejected'],
            datasets: [{
                label: 'Correction Requests',
                data: [{{ $pendingCount }}, {{ $approvedCount }}, {{ $rejectedCount }}],
                backgroundColor: ['#f59e0b', '#10b981', '#ef4444'],
                borderRadius: 10,
                barThickness: 38
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                    grid: { color: '#f1f5f9' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
});
</script>
@endpush
