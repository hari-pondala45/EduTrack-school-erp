@extends('layouts.app')

@section('title', 'New Correction Request — EduTrack ERP')
@section('page-title', 'Submit Attendance Correction')
@section('page-subtitle', 'Propose a verified attendance adjustment for principal approval')

@section('topbar-actions')
    <a href="{{ route('teacher.corrections.index') }}" class="btn btn-light border btn-sm edu-btn">
        <i class="bi bi-arrow-left me-1"></i> My Requests
    </a>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="edu-card p-4 p-md-5">
            @if($errors->any())
                <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i> Please fix the following issues:</div>
                    <ul class="mb-0 small ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('teacher.corrections.store') }}" method="POST" id="correctionForm" data-loading-submit>
                @csrf

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="class_id" class="form-label fw-semibold small">Assigned Class <span class="text-danger">*</span></label>
                        <select name="class_id" id="class_id" class="form-select @error('class_id') is-invalid @enderror" required>
                            <option value="">Select assigned class...</option>
                            @foreach($assignedClasses as $class)
                                <option value="{{ $class->id }}" @selected((string) $defaultClassId === (string) $class->id)>
                                    {{ $class->name }} ({{ $class->academic_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="student_id" class="form-label fw-semibold small">Student <span class="text-danger">*</span></label>
                        <select name="student_id" id="student_id" class="form-select @error('student_id') is-invalid @enderror" required>
                            <option value="">Select student...</option>
                            @foreach($students as $student)
                                @php
                                    $selectedStudentId = old('student_id', $preselectedAttendance?->student_id);
                                @endphp
                                <option value="{{ $student->id }}" @selected((string) $selectedStudentId === (string) $student->id)>
                                    {{ $student->name }} ({{ $student->admission_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="attendance_date" class="form-label fw-semibold small">Attendance Date <span class="text-danger">*</span></label>
                        @php
                            $defaultDate = old('attendance_date', $preselectedAttendance?->attendance_date?->toDateString() ?? $availableDates->first());
                        @endphp
                        <input
                            type="date"
                            name="attendance_date"
                            id="attendance_date"
                            value="{{ $defaultDate }}"
                            class="form-control @error('attendance_date') is-invalid @enderror"
                            required
                        >
                        @if($availableDates->isNotEmpty())
                            <div class="form-text small">
                                Recent dates:
                                @foreach($availableDates->take(4) as $d)
                                    <button type="button" class="btn btn-link btn-sm p-0 me-2 text-decoration-none js-quick-date" data-date="{{ $d }}">
                                        {{ \Carbon\Carbon::parse($d)->format('M d') }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label for="proposed_status" class="form-label fw-semibold small">Proposed Attendance Status <span class="text-danger">*</span></label>
                        <select name="proposed_status" id="proposed_status" class="form-select @error('proposed_status') is-invalid @enderror" required>
                            <option value="">Select proposed status...</option>
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('proposed_status') === $status->value)>
                                    {{ $status->value }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Live Side-by-Side Current vs Proposed Preview -->
                <div class="edu-status-compare mb-4">
                    <div class="edu-status-box">
                        <div class="text-muted text-uppercase fw-bold mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                            Current Recorded Status
                        </div>
                        <div id="currentStatusPreview">
                            @if($preselectedAttendance)
                                <span class="edu-badge {{ $preselectedAttendance->status->badgeClass() }}">
                                    <span class="edu-badge-dot"></span>
                                    {{ $preselectedAttendance->status->value }}
                                </span>
                            @else
                                <span class="text-muted small">Select class, student &amp; date</span>
                            @endif
                        </div>
                    </div>

                    <div class="text-muted d-none d-sm-block">
                        <i class="bi bi-arrow-right-circle-fill fs-4 text-primary"></i>
                    </div>

                    <div class="edu-status-box">
                        <div class="text-muted text-uppercase fw-bold mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                            Proposed New Status
                        </div>
                        <div id="proposedStatusPreview">
                            <span class="text-muted small">Choose proposed status</span>
                        </div>
                    </div>
                </div>

                <div id="duplicateWarning" class="alert alert-warning border-0 small d-none mb-4">
                    <i class="bi bi-hourglass-split me-1"></i> A pending correction request already exists for this attendance record.
                </div>

                <div id="sameStatusWarning" class="alert alert-danger border-0 small d-none mb-4">
                    <i class="bi bi-exclamation-triangle me-1"></i> Proposed status cannot be identical to the current recorded status.
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between">
                        <label for="reason" class="form-label fw-semibold small">Mandatory Correction Reason <span class="text-danger">*</span></label>
                        <span class="small text-muted"><span id="reasonCount">0</span>/1000</span>
                    </div>
                    <textarea
                        name="reason"
                        id="reason"
                        rows="4"
                        maxlength="1000"
                        class="form-control @error('reason') is-invalid @enderror"
                        placeholder="Explain clearly why the attendance status needs to be corrected (e.g., student attended morning assembly or submitted medical slip)..."
                        required
                    >{{ old('reason') }}</textarea>
                </div>

                <div class="d-flex align-items-center justify-content-end gap-2">
                    <a href="{{ route('teacher.attendance.index') }}" class="btn btn-light border edu-btn px-4">Cancel</a>
                    <button type="submit" id="submitCorrectionBtn" class="btn btn-edu-primary edu-btn px-4" data-loading-text="Submitting Request...">
                        <i class="bi bi-send-check me-2"></i>Submit Correction Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="edu-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-shield-check text-primary me-2"></i>Validation &amp; Governance</h2>
            <ul class="list-unstyled small text-muted mb-0 d-grid gap-2">
                <li><i class="bi bi-check2 text-success me-2"></i>Only classes assigned to your account are accessible.</li>
                <li><i class="bi bi-check2 text-success me-2"></i>An attendance record must exist for the selected student and date.</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Proposed status must differ from the current status.</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Principal approval is required before attendance changes.</li>
                <li><i class="bi bi-check2 text-success me-2"></i>All requests and decisions are permanently audited.</li>
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const classSelect = document.getElementById('class_id');
    const studentSelect = document.getElementById('student_id');
    const dateInput = document.getElementById('attendance_date');
    const proposedSelect = document.getElementById('proposed_status');
    const currentPreview = document.getElementById('currentStatusPreview');
    const proposedPreview = document.getElementById('proposedStatusPreview');
    const duplicateWarning = document.getElementById('duplicateWarning');
    const sameStatusWarning = document.getElementById('sameStatusWarning');
    const reasonInput = document.getElementById('reason');
    const reasonCount = document.getElementById('reasonCount');
    const lookupUrl = @json(route('teacher.attendance.lookup'));

    let currentStatusValue = @json($preselectedAttendance?->status?->value);

    const badgeMarkup = (status) => {
        const cls = {
            Present: 'badge-status-present',
            Absent: 'badge-status-absent',
            Late: 'badge-status-late'
        }[status] || 'text-bg-secondary';
        return `<span class="edu-badge ${cls}"><span class="edu-badge-dot"></span>${status}</span>`;
    };

    const updateProposedPreview = () => {
        const val = proposedSelect.value;
        proposedPreview.innerHTML = val
            ? badgeMarkup(val)
            : '<span class="text-muted small">Choose proposed status</span>';

        if (currentStatusValue && val && currentStatusValue === val) {
            sameStatusWarning.classList.remove('d-none');
        } else {
            sameStatusWarning.classList.add('d-none');
        }
    };

    const refreshLookup = async (reloadStudents = false) => {
        const classId = classSelect.value;
        if (!classId) {
            studentSelect.innerHTML = '<option value="">Select student...</option>';
            currentPreview.innerHTML = '<span class="text-muted small">Select class, student &amp; date</span>';
            return;
        }

        const params = new URLSearchParams({ class_id: classId });
        if (!reloadStudents && studentSelect.value) {
            params.set('student_id', studentSelect.value);
        }
        if (dateInput.value) {
            params.set('attendance_date', dateInput.value);
        }

        if (studentSelect.value && dateInput.value) {
            currentPreview.innerHTML = '<div class="edu-skeleton w-75"></div>';
        }

        try {
            const response = await fetch(`${lookupUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();

            if (reloadStudents) {
                const previous = studentSelect.value;
                studentSelect.innerHTML = '<option value="">Select student...</option>';
                (data.students || []).forEach((s) => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = `${s.name} (${s.admission_number})`;
                    if (String(s.id) === String(previous)) opt.selected = true;
                    studentSelect.appendChild(opt);
                });
            }

            if (data.attendance) {
                currentStatusValue = data.attendance.status;
                currentPreview.innerHTML = badgeMarkup(data.attendance.status);
                duplicateWarning.classList.toggle('d-none', !data.attendance.has_pending);
            } else {
                currentStatusValue = null;
                duplicateWarning.classList.add('d-none');
                currentPreview.innerHTML = (studentSelect.value && dateInput.value)
                    ? '<span class="text-danger small fw-semibold"><i class="bi bi-x-circle me-1"></i>No record for this date</span>'
                    : '<span class="text-muted small">Select student &amp; date</span>';
            }
            updateProposedPreview();
        } catch (err) {
            console.error(err);
        }
    };

    classSelect.addEventListener('change', () => refreshLookup(true));
    studentSelect.addEventListener('change', () => refreshLookup(false));
    dateInput.addEventListener('change', () => refreshLookup(false));
    proposedSelect.addEventListener('change', updateProposedPreview);

    document.querySelectorAll('.js-quick-date').forEach((btn) => {
        btn.addEventListener('click', () => {
            dateInput.value = btn.getAttribute('data-date') || '';
            refreshLookup(false);
        });
    });

    const syncReasonCount = () => {
        reasonCount.textContent = String(reasonInput.value.length);
    };
    reasonInput.addEventListener('input', syncReasonCount);
    syncReasonCount();
    updateProposedPreview();
    if (classSelect.value && studentSelect.value && dateInput.value) {
        refreshLookup(false);
    }
});
</script>
@endpush
