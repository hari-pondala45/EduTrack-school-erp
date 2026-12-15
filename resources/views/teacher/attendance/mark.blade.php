@extends('layouts.app')

@section('title', 'Mark Daily Attendance — EduTrack ERP')
@section('page-title', 'Mark Daily Attendance')
@section('page-subtitle', 'Tick Present, Absent, or Late for students — updates Principal Daily Attendance or queues corrections for approval')

@section('topbar-actions')
    <a href="{{ route('teacher.attendance.index') }}" class="btn btn-light border btn-sm edu-btn px-3">
        <i class="bi bi-arrow-left me-1"></i> View Attendance Records
    </a>
@endsection

@section('content')
@php
    $todayStr = now()->toDateString();
    $tomorrowStr = now()->addDay()->toDateString();
@endphp

<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('teacher.attendance.mark') }}" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label for="mark_class_id" class="form-label small fw-semibold">Assigned Class</label>
            <select name="class_id" id="mark_class_id" class="form-select" onchange="this.form.submit()">
                @foreach($assignedClasses as $class)
                    <option value="{{ $class->id }}" @selected((int) $selectedClassId === (int) $class->id)>
                        {{ $class->name }} ({{ $class->academic_year }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-5">
            <label for="mark_date" class="form-label small fw-semibold">Attendance Date</label>
            <div class="d-flex gap-2">
                <input type="date" name="attendance_date" id="mark_date" value="{{ $selectedDate }}" class="form-control" onchange="this.form.submit()">
                <a href="{{ route('teacher.attendance.mark', ['class_id' => $selectedClassId, 'attendance_date' => $todayStr]) }}"
                   class="btn btn-sm {{ $selectedDate === $todayStr ? 'btn-primary' : 'btn-light border' }} text-nowrap d-flex align-items-center">
                    Today
                </a>
                <a href="{{ route('teacher.attendance.mark', ['class_id' => $selectedClassId, 'attendance_date' => $tomorrowStr]) }}"
                   class="btn btn-sm {{ $selectedDate === $tomorrowStr ? 'btn-primary' : 'btn-light border' }} text-nowrap d-flex align-items-center">
                    Next Day
                </a>
            </div>
        </div>

        <div class="col-md-3 d-flex">
            <button type="submit" class="btn btn-edu-primary edu-btn w-100">
                <i class="bi bi-search me-1"></i> Load Roster
            </button>
        </div>
    </form>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please provide a reason for each modified student below:</div>
        <ul class="mb-0 small ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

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
                    <small class="text-muted">
                        Tick <strong>Present / Absent / Late</strong>. New entries save directly; changes to existing records go straight to the Principal's Approval Queue.
                    </small>
                </div>
                <button type="button" id="markAllPresentBtn" class="btn btn-sm btn-outline-success edu-btn">
                    <i class="bi bi-check-all me-1"></i> Tick Unrecorded as Present
                </button>
            </div>

            <div class="table-responsive">
                <table class="table edu-table mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Admission No.</th>
                            <th>Tick Attendance Status</th>
                            <th>Reason (If Modifying Saved Record)</th>
                            <th class="text-end">Workflow State</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $existing = $existingAttendance->get($student->id);
                                $hasPending = $existing?->correctionRequests?->isNotEmpty() ?? false;
                                $originalVal = $existing?->status?->value;
                                $currentVal = old("statuses.{$student->id}", $originalVal ?? 'Present');
                                $isModified = $existing !== null && $currentVal !== $originalVal;
                            @endphp
                            <tr class="js-mark-row" data-student-id="{{ $student->id }}" data-original="{{ $originalVal ?? '' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="edu-avatar">{{ strtoupper(substr($student->name, 0, 2)) }}</div>
                                        <span class="fw-semibold">{{ $student->name }}</span>
                                    </div>
                                </td>
                                <td><span class="badge text-bg-light border font-monospace">{{ $student->admission_number }}</span></td>
                                <td>
                                    @if($hasPending)
                                        <input type="hidden" name="statuses[{{ $student->id }}]" value="{{ $existing->status->value }}">
                                        <span class="edu-badge {{ $existing->status->badgeClass() }}">{{ $existing->status->value }}</span>
                                    @else
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Attendance status for {{ $student->name }}">
                                            @foreach($statuses as $status)
                                                @php
                                                    $btnColor = match ($status->value) {
                                                        'Present' => 'btn-outline-success',
                                                        'Absent' => 'btn-outline-danger',
                                                        'Late' => 'btn-outline-warning',
                                                    };
                                                    $icon = match ($status->value) {
                                                        'Present' => 'bi-check-lg',
                                                        'Absent' => 'bi-x-lg',
                                                        'Late' => 'bi-clock',
                                                    };
                                                @endphp
                                                <input
                                                    type="radio"
                                                    class="btn-check js-mark-radio {{ $existing === null ? 'js-new-radio' : '' }}"
                                                    name="statuses[{{ $student->id }}]"
                                                    id="st_{{ $student->id }}_{{ $status->value }}"
                                                    value="{{ $status->value }}"
                                                    data-status="{{ $status->value }}"
                                                    data-student-id="{{ $student->id }}"
                                                    @checked($currentVal === $status->value)
                                                >
                                                <label class="btn {{ $btnColor }}" for="st_{{ $student->id }}_{{ $status->value }}">
                                                    <i class="bi {{ $icon }} me-1"></i>{{ $status->value }}
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td style="min-width: 230px;">
                                    @if($hasPending)
                                        <span class="small text-warning fw-semibold">Awaiting Principal review</span>
                                    @elseif($existing)
                                        <div class="js-reason-wrap {{ $isModified ? '' : 'd-none' }}" id="reason_wrap_{{ $student->id }}">
                                            <input
                                                type="text"
                                                name="reasons[{{ $student->id }}]"
                                                id="reason_input_{{ $student->id }}"
                                                value="{{ old("reasons.{$student->id}") }}"
                                                class="form-control form-control-sm @error("reasons.{$student->id}") is-invalid @enderror"
                                                placeholder="Reason for Principal approval..."
                                                @disabled(! $isModified)
                                            >
                                        </div>
                                        <span class="small text-muted js-unchanged-hint {{ $isModified ? 'd-none' : '' }}" id="hint_{{ $student->id }}">
                                            Saved ({{ $existing->status->value }}) — tick another to change
                                        </span>
                                    @else
                                        <span class="small text-success fw-medium">Direct save (new date)</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($hasPending)
                                        <span class="badge rounded-pill bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2">
                                            <i class="bi bi-hourglass-split me-1"></i> Pending Approval
                                        </span>
                                    @elseif($existing)
                                        <span class="badge text-bg-light border js-state-badge" id="badge_{{ $student->id }}">
                                            {{ $isModified ? 'Queued for Principal' : 'Recorded' }}
                                        </span>
                                    @else
                                        <span class="badge text-bg-success bg-opacity-10 text-success border border-success border-opacity-25">New Entry</span>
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
                    <i class="bi bi-check2-circle me-2"></i>Save Attendance &amp; Submit Changes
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
    if (btn) {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.js-new-radio[data-status="Present"]').forEach((radio) => {
                radio.checked = true;
            });
        });
    }

    document.querySelectorAll('.js-mark-radio').forEach((radio) => {
        radio.addEventListener('change', () => {
            const sid = radio.getAttribute('data-student-id');
            const row = radio.closest('.js-mark-row');
            const original = row?.getAttribute('data-original') || '';
            if (!original) return;

            const changed = radio.value !== original;
            const wrap = document.getElementById(`reason_wrap_${sid}`);
            const input = document.getElementById(`reason_input_${sid}`);
            const hint = document.getElementById(`hint_${sid}`);
            const badge = document.getElementById(`badge_${sid}`);

            if (wrap && input) {
                wrap.classList.toggle('d-none', !changed);
                input.disabled = !changed;
                if (changed && !input.value.trim()) {
                    input.value = `Updated attendance on sheet from ${original} to ${radio.value}.`;
                }
            }
            if (hint) {
                hint.classList.toggle('d-none', changed);
            }
            if (badge) {
                badge.textContent = changed ? 'Queued for Principal' : 'Recorded';
                badge.className = changed
                    ? 'badge text-bg-warning text-dark js-state-badge'
                    : 'badge text-bg-light border js-state-badge';
            }
        });
    });
});
</script>
@endpush
