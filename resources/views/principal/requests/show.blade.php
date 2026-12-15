@extends('layouts.app')

@section('title', "Request #{$correctionRequest->id} — EduTrack ERP")
@section('page-title', "Correction Request #{$correctionRequest->id}")
@section('page-subtitle', "{$correctionRequest->student->name} · {$correctionRequest->schoolClass->name}")

@section('topbar-actions')
    <a href="{{ route('principal.requests.index') }}" class="btn btn-light border btn-sm edu-btn">
        <i class="bi bi-arrow-left me-1"></i> Back to Queue
    </a>
@endsection

@section('content')
@if(session('decision_animation') === 'approved')
    <div class="edu-decision-banner bg-success bg-opacity-10 border border-success border-opacity-25 mb-4">
        <div class="edu-check-circle bg-success text-white">
            <i class="bi bi-check-lg"></i>
        </div>
        <div>
            <div class="fw-bold text-success">Approval Committed &amp; Audited</div>
            <div class="small text-dark">Original attendance record was updated atomically and permanently logged.</div>
        </div>
    </div>
@elseif(session('decision_animation') === 'rejected')
    <div class="edu-decision-banner bg-danger bg-opacity-10 border border-danger border-opacity-25 mb-4">
        <div class="edu-check-circle bg-danger text-white">
            <i class="bi bi-x-lg"></i>
        </div>
        <div>
            <div class="fw-bold text-danger">Rejection Recorded &amp; Audited</div>
            <div class="small text-dark">Original attendance status remains unchanged and the decision reason has been logged.</div>
        </div>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="edu-card p-4 p-md-5 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 pb-3 border-bottom">
                <div>
                    <span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 0.06em;">Attendance Change Proposal</span>
                    <h2 class="h5 fw-bold mb-0 mt-1">{{ $correctionRequest->student->name }} ({{ $correctionRequest->student->admission_number }})</h2>
                </div>
                <span class="edu-badge {{ $correctionRequest->status->badgeClass() }} fs-6 px-3 py-2">
                    <span class="edu-badge-dot"></span>
                    {{ $correctionRequest->status->value }}
                </span>
            </div>

            <!-- Side-by-Side Current vs Proposed Attendance Status -->
            <div class="edu-status-compare mb-4">
                <div class="edu-status-box">
                    <div class="small text-muted fw-semibold mb-2">Current Recorded Status</div>
                    <span class="edu-badge {{ $correctionRequest->current_status->badgeClass() }} fs-6">
                        <span class="edu-badge-dot"></span>
                        {{ $correctionRequest->current_status->value }}
                    </span>
                </div>

                <div class="text-primary">
                    <i class="bi bi-arrow-right-circle-fill fs-3"></i>
                </div>

                <div class="edu-status-box border-primary border-opacity-25 bg-primary bg-opacity-10">
                    <div class="small text-primary fw-semibold mb-2">Proposed Status</div>
                    <span class="edu-badge {{ $correctionRequest->proposed_status->badgeClass() }} fs-6">
                        <span class="edu-badge-dot"></span>
                        {{ $correctionRequest->proposed_status->value }}
                    </span>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-muted">Class &amp; School</div>
                        <div class="fw-semibold">{{ $correctionRequest->schoolClass->name }}</div>
                        <div class="small text-muted">{{ $correctionRequest->school->name }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-muted">Attendance Date</div>
                        <div class="fw-semibold">{{ $correctionRequest->attendance->attendance_date->format('l, M d, Y') }}</div>
                        <div class="small text-muted">Live DB Status: <strong>{{ $correctionRequest->attendance->status->value }}</strong></div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-muted">Requested By</div>
                        <div class="fw-semibold">{{ $correctionRequest->teacher->name }}</div>
                        <div class="small text-muted">{{ $correctionRequest->teacher->email }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-muted">Submitted At</div>
                        <div class="fw-semibold">{{ $correctionRequest->requested_at->format('M d, Y · h:i A') }}</div>
                        <div class="small text-muted">{{ $correctionRequest->requested_at->diffForHumans() }}</div>
                    </div>
                </div>
            </div>

            <div class="p-3 rounded-3 border bg-white mb-4">
                <div class="small fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.05em;">Teacher's Correction Reason</div>
                <p class="mb-0">{{ $correctionRequest->reason }}</p>
            </div>

            @if($correctionRequest->isPending())
                <div class="d-flex flex-wrap gap-3 justify-content-end pt-3 border-top">
                    <button type="button" class="btn btn-outline-danger edu-btn px-4" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="bi bi-x-circle me-2"></i>Reject Request
                    </button>
                    <button type="button" class="btn btn-success edu-btn px-4" data-bs-toggle="modal" data-bs-target="#approveModal">
                        <i class="bi bi-check-circle me-2"></i>Approve &amp; Update Attendance
                    </button>
                </div>
            @else
                <div class="p-3 rounded-3 bg-light border">
                    <div class="fw-semibold mb-1">
                        <i class="bi bi-lock-fill text-muted me-1"></i>
                        Decision Finalized ({{ $correctionRequest->status->value }})
                    </div>
                    <div class="small text-muted">
                        Decided by <strong>{{ $correctionRequest->decider?->name ?? 'Principal' }}</strong>
                        on {{ $correctionRequest->decided_at?->format('M d, Y · h:i A') }}.
                    </div>
                    @if($correctionRequest->decision_reason)
                        <div class="mt-2 small"><strong>Decision Remarks:</strong> {{ $correctionRequest->decision_reason }}</div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="edu-card p-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-shield-check text-primary me-2"></i>Audit Trail Status</h3>
            @if($correctionRequest->decisionLog)
                @php($log = $correctionRequest->decisionLog)
                <div class="d-grid gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Audit ID</span>
                        <span class="fw-semibold font-monospace">#LOG-{{ $log->id }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Decision</span>
                        <span class="edu-badge {{ $log->decision->badgeClass() }}">{{ $log->decision->value }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Old Status</span>
                        <span class="fw-semibold">{{ $log->old_status->value }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Final Status</span>
                        <span class="fw-semibold">{{ $log->final_status->value }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Decided By</span>
                        <span class="fw-semibold">{{ $log->decider->name }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Logged At</span>
                        <span class="fw-semibold">{{ $log->created_at->format('M d, Y H:i') }}</span>
                    </div>
                    <hr class="my-1">
                    <div>
                        <div class="text-muted mb-1">Recorded Reason</div>
                        <div class="p-2 rounded bg-light border">{{ $log->reason }}</div>
                    </div>
                </div>
            @else
                <p class="small text-muted mb-0">
                    Pending decision. Once approved or rejected, an immutable audit record will be atomically created inside a row-locked transaction.
                </p>
            @endif
        </div>
    </div>
</div>

@if($correctionRequest->isPending())
@push('modals')
    <!-- Approve Confirmation Modal -->
    <div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="{{ route('principal.requests.approve', $correctionRequest) }}" method="POST" data-loading-submit>
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold text-success" id="approveModalLabel">
                            <i class="bi bi-check-circle-fill me-2"></i>Confirm Attendance Approval
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            You are approving request <strong>#{{ $correctionRequest->id }}</strong> for
                            <strong>{{ $correctionRequest->student->name }}</strong>. Attendance will change from
                            <strong>{{ $correctionRequest->current_status->value }}</strong> to
                            <strong>{{ $correctionRequest->proposed_status->value }}</strong>.
                        </p>
                        <label for="approve_reason" class="form-label small fw-semibold">Optional Approval Note</label>
                        <textarea name="decision_reason" id="approve_reason" rows="3" class="form-control" placeholder="Optional verification note for audit trail..."></textarea>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border edu-btn" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success edu-btn" data-loading-text="Approving...">
                            Confirm Approval
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reject Confirmation Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="{{ route('principal.requests.reject', $correctionRequest) }}" method="POST" data-loading-submit>
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold text-danger" id="rejectModalLabel">
                            <i class="bi bi-x-circle-fill me-2"></i>Confirm Request Rejection
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Rejecting request <strong>#{{ $correctionRequest->id }}</strong> will keep
                            <strong>{{ $correctionRequest->student->name }}</strong>'s attendance as
                            <strong>{{ $correctionRequest->current_status->value }}</strong>.
                        </p>
                        <label for="reject_reason" class="form-label small fw-semibold">Mandatory Rejection Reason <span class="text-danger">*</span></label>
                        <textarea name="decision_reason" id="reject_reason" rows="3" class="form-control" required placeholder="Explain why this correction request is being rejected...">{{ old('decision_reason') }}</textarea>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border edu-btn" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger edu-btn" data-loading-text="Rejecting...">
                            Confirm Rejection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endpush
@endif
@endsection
