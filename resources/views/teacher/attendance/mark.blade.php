@extends('layouts.app')

@section('title', 'Mark Daily Attendance — EduTrack ERP')
@section('page-title', 'Mark Daily Attendance')
@section('page-subtitle', 'Record daily attendance for your assigned classes')

@section('topbar-actions')
    <a href="{{ route('teacher.attendance.index') }}" class="btn btn-light border btn-sm edu-btn px-3">
        <i class="bi bi-arrow-left me-1"></i> View Attendance Records
    </a>
@endsection

@section('content')
<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('teacher.attendance.mark') }}" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="mark_class_id" class="form-label small fw-semibold">Assigned Class</label>
            <select name="class_id" id="mark_class_id" class="form-select" onchange="this.form.submit()">
                @foreach($assignedClasses as $class)
                    <option value="{{ $class->id }}" @selected((int) $selectedClassId === (int) $class->id)>
                        {{ $class->name }} ({{ $class->academic_year }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4">
            <label for="mark_date" class="form-label small fw-semibold">Attendance Date</label>
            <input type="date" name="attendance_date" id="mark_date" value="{{ $selectedDate }}" class="form-control" onchange="this.form.submit()">
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-edu-primary edu-btn flex-grow-1">
                <i class="bi bi-search me-1"></i> Load Roster
            </button>
        </div>
    </form>
</div>

@if($students->isEmpty())
    <div class="edu-card edu-empty-state">
        <i class="bi bi-people fs-1 text-muted d-block mb-2"></i>
        <div class="fw-semibold">No students found in this assigned class</div>
    </div>
@else
    <form action="{{ route('teacher.attendance.storeDaily') }}" method="POST" data-loading-submit>
        @csrf
        <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
        <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">

        <div class="edu-card overflow-hidden">
            <div class="p-4 pb-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">
                        Roster for {{ \Carbon\Carbon::parse($selectedDate)->format('l, M d, Y') }}
                    </h2>
                    <small class="text-muted">Already-saved attendance records stay protected by the Principal Correction workflow.</small>
                </div>
                <button type="button" id="markAllPresentBtn" class="btn btn-sm btn-outline-success edu-btn">
                    <i class="bi bi-check-all me-1"></i> Mark Unrecorded as Present
                </button>
            </div>

            <div class="table-responsive">
                <table class="table edu-table mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Admission No.</th>
                            <th>Status Selection</th>
                            <th class="text-end">Record State</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $existing = $existingAttendance->get($student->id);
                                $currentVal = $existing?->status?->value ?? 'Present';
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="edu-avatar">{{ strtoupper(substr($student->name, 0, 2)) }}</div>
                                        <span class="fw-semibold">{{ $student->name }}</span>
                                    </div>
                                </td>
                                <td><span class="badge text-bg-light border font-monospace">{{ $student->admission_number }}</span></td>
                                <td>
                                    @if($existing)
                                        <input type="hidden" name="statuses[{{ $student->id }}]" value="{{ $existing->status->value }}">
                                        <span class="edu-badge {{ $existing->status->badgeClass() }}">
                                            <span class="edu-badge-dot"></span>
                                            {{ $existing->status->value }}
                                        </span>
                                    @else
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Attendance status for {{ $student->name }}">
                                            @foreach($statuses as $status)
                                                @php
                                                    $btnColor = match ($status->value) {
                                                        'Present' => 'btn-outline-success',
                                                        'Absent' => 'btn-outline-danger',
                                                        'Late' => 'btn-outline-warning',
                                                    };
                                                @endphp
                                                <input
                                                    type="radio"
                                                    class="btn-check js-mark-radio"
                                                    name="statuses[{{ $student->id }}]"
                                                    id="st_{{ $student->id }}_{{ $status->value }}"
                                                    value="{{ $status->value }}"
                                                    data-status="{{ $status->value }}"
                                                    @checked($currentVal === $status->value)
                                                >
                                                <label class="btn {{ $btnColor }}" for="st_{{ $student->id }}_{{ $status->value }}">
                                                    {{ $status->value }}
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($existing)
                                        <a href="{{ route('teacher.corrections.create', ['attendance_id' => $existing->id]) }}" class="btn btn-sm btn-light border edu-btn">
                                            <i class="bi bi-pencil-square me-1"></i> Request Correction
                                        </a>
                                    @else
                                        <span class="badge text-bg-light border text-muted">Ready to Save</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-top bg-light bg-opacity-50 d-flex justify-content-end gap-2">
                <a href="{{ route('teacher.attendance.index') }}" class="btn btn-light border edu-btn px-4">Cancel</a>
                <button type="submit" class="btn btn-edu-primary edu-btn px-4" data-loading-text="Saving Attendance...">
                    <i class="bi bi-check2-circle me-2"></i>Save Daily Attendance
                </button>
            </div>
        </div>
    </form>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('markAllPresentBtn');
    if (!btn) return;
    btn.addEventListener('click', () => {
        document.querySelectorAll('.js-mark-radio[data-status="Present"]').forEach((radio) => {
            radio.checked = true;
        });
    });
});
</script>
@endpush
