@extends('layouts.app')

@section('title', 'AI Outreach, Calls & Attendance Marks — EduTrack ERP')
@section('page-title', 'AI Assistant, Parent Calls & Attendance Marks')
@section('page-subtitle', 'Send AI parent updates, run AI voice calls, inspect marks, or query student profiles by voice')

@section('content')
<!-- Top Filter Bar -->
<div class="edu-card p-4 mb-4">
    <form method="GET" action="{{ route('ai.index') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="ai_date" class="form-label small fw-semibold">Attendance Date</label>
            <input type="date" name="attendance_date" id="ai_date" value="{{ $selectedDate }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label for="ai_class" class="form-label small fw-semibold">Class</label>
            <select name="class_id" id="ai_class" class="form-select">
                <option value="">All Authorized Classes</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) $selectedClassId === (string) $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="ai_status" class="form-label small fw-semibold">Attendance Status</label>
            <select name="status" id="ai_status" class="form-select">
                <option value="">All Statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-edu-primary edu-btn flex-grow-1">Filter Roster</button>
            <a href="{{ route('ai.index') }}" class="btn btn-light border edu-btn" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<div class="row g-4 mb-4">
    <!-- Left: Embedded Voice & Chat AI Console -->
    <div class="col-lg-5">
        <div class="edu-card overflow-hidden h-100 d-flex flex-column">
            <div class="p-3 bg-dark text-white d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #0b1638, #4f46e5) !important;">
                <div class="d-flex align-items-center gap-2">
                    <span class="edu-ai-orb"><i class="bi bi-mic-fill"></i></span>
                    <div>
                        <div class="fw-bold small">AI Voice &amp; Chat Desk</div>
                        <div class="text-white-50" style="font-size: 0.72rem;">Tap Mic and say: "Give me a student's details"</div>
                    </div>
                </div>
                <span class="badge bg-white bg-opacity-25 text-white">Live Scope</span>
            </div>

            <div id="aiPageMessages" class="edu-ai-messages" style="min-height: 290px; max-height: 360px;">
                <div class="edu-ai-bubble edu-ai-bubble-bot">
                    <div class="fw-semibold mb-1">Ready for Voice or Text Commands</div>
                    <div class="small text-muted mb-2">Ask about any student in your authorized classes/school — attendance history, Mid-Term marks, parent phone, and AI call status.</div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-xs btn-light border js-page-ai-quick" data-query="Who is absent today?">Who is absent?</button>
                        <button type="button" class="btn btn-xs btn-light border js-page-ai-quick" data-query="Show attendance marks">Marks summary</button>
                        @if($students->isNotEmpty())
                            <button type="button" class="btn btn-xs btn-light border js-page-ai-quick" data-query="Give me {{ $students->first()->name }} details">
                                {{ $students->first()->name }} details
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <form id="aiPageForm" class="edu-ai-input-bar">
                <button type="button" id="aiPageMicBtn" class="btn btn-light border edu-ai-mic-btn" title="Tap microphone and speak">
                    <i class="bi bi-mic-fill"></i>
                </button>
                <input type="text" id="aiPageInput" class="form-control form-control-sm" placeholder="Speak or type student name / query...">
                <button type="submit" class="btn btn-edu-primary btn-sm px-3">Ask AI</button>
            </form>
        </div>
    </div>

    <!-- Right: AI Parent Message & AI Voice Call Queue -->
    <div class="col-lg-7">
        <div class="edu-card overflow-hidden h-100">
            <div class="p-4 pb-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">Parent AI Message &amp; AI Call Queue ({{ \Carbon\Carbon::parse($selectedDate)->format('M d, Y') }})</h2>
                    <small class="text-muted">Launch an AI message or simulated AI parent call &amp; record parent response</small>
                </div>
            </div>

            <div class="table-responsive" style="max-height: 410px;">
                <table class="table edu-table mb-0">
                    <thead>
                        <tr>
                            <th>Student &amp; Parent</th>
                            <th>Status</th>
                            <th>Marks Avg</th>
                            <th class="text-end">AI Outreach</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($outreachRows as $row)
                            @php
                                $s = $row['student'];
                                $att = $row['attendance'];
                                $stVal = $row['status'];
                                $badgeCls = match ($stVal) {
                                    'Present' => 'badge-status-present',
                                    'Absent' => 'badge-status-absent',
                                    'Late' => 'badge-status-late',
                                    default => 'text-bg-light border',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $s->name }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $s->schoolClass->name }} · {{ $s->parent_name ?? 'Guardian' }} ({{ $s->parent_phone ?? 'N/A' }})
                                    </div>
                                </td>
                                <td>
                                    <span class="edu-badge {{ $badgeCls }}">{{ $stVal }}</span>
                                </td>
                                <td class="small fw-bold">{{ $row['average_marks'] }}%</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary edu-btn js-open-outreach"
                                            data-channel="message"
                                            data-student-id="{{ $s->id }}"
                                            data-attendance-id="{{ $att?->id }}"
                                            data-student-name="{{ $s->name }}"
                                            data-parent-name="{{ $s->parent_name ?? 'Parent' }}"
                                            data-parent-phone="{{ $s->parent_phone ?? '' }}"
                                            data-status="{{ $stVal }}"
                                            data-draft="{{ $row['draft_message'] }}"
                                        >
                                            <i class="bi bi-chat-dots me-1"></i>AI Msg
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-edu-primary edu-btn js-open-outreach"
                                            data-channel="ai_call"
                                            data-student-id="{{ $s->id }}"
                                            data-attendance-id="{{ $att?->id }}"
                                            data-student-name="{{ $s->name }}"
                                            data-parent-name="{{ $s->parent_name ?? 'Parent' }}"
                                            data-parent-phone="{{ $s->parent_phone ?? '' }}"
                                            data-status="{{ $stVal }}"
                                            data-draft="{{ $row['draft_message'] }}"
                                        >
                                            <i class="bi bi-telephone-fill me-1"></i>AI Call
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="edu-empty-state">No students match your current filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Attendance & Academic Marks Matrix -->
<div class="edu-card overflow-hidden mb-4">
    <div class="p-4 pb-3 border-bottom">
        <h2 class="h6 fw-bold mb-0">Attendance &amp; Academic Marks Summary</h2>
        <small class="text-muted">Combined attendance rate and Mid-Term 2026 subject scores for authorized students</small>
    </div>
    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Attendance Rate</th>
                    <th>Subject Marks (Mid-Term 2026)</th>
                    <th>Average</th>
                    <th class="text-end">AI Inspect</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $student)
                    @php
                        $totalAtt = $student->attendances->count();
                        $pCount = $student->attendances->where('status', \App\Enums\AttendanceStatus::Present)->count();
                        $lCount = $student->attendances->where('status', \App\Enums\AttendanceStatus::Late)->count();
                        $aCount = $student->attendances->where('status', \App\Enums\AttendanceStatus::Absent)->count();
                        $attPct = $totalAtt > 0 ? round((($pCount + $lCount) / $totalAtt) * 100, 1) : 0;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold small">{{ $student->name }}</div>
                            <div class="text-muted font-monospace" style="font-size: 0.72rem;">{{ $student->admission_number }}</div>
                        </td>
                        <td class="small">{{ $student->schoolClass->name }}</td>
                        <td class="small">
                            <span class="fw-bold">{{ $attPct }}%</span>
                            <span class="text-muted">({{ $pCount }}P / {{ $aCount }}A / {{ $lCount }}L)</span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach($student->marks as $mark)
                                    <span class="badge text-bg-light border">
                                        {{ $mark->subject }}: <strong>{{ $mark->marks_obtained }}/{{ $mark->max_marks }}</strong>
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="fw-bold text-primary">{{ $student->averageMarksPercentage() }}%</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-light border edu-btn js-page-ai-quick" data-query="Give me {{ $student->name }} details">
                                <i class="bi bi-stars text-primary me-1"></i>Ask AI
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- AI Outreach & Call Logs -->
<div class="edu-card overflow-hidden">
    <div class="p-4 pb-3 border-bottom">
        <h2 class="h6 fw-bold mb-0">AI Parent Message &amp; Voice Call Logs</h2>
        <small class="text-muted">Recorded AI outreach interactions, transcripts, and parent responses</small>
    </div>
    <div class="table-responsive">
        <table class="table edu-table mb-0">
            <thead>
                <tr>
                    <th>Student &amp; Parent</th>
                    <th>Channel</th>
                    <th>Attendance</th>
                    <th>Outcome &amp; Parent Response</th>
                    <th>Initiated By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td>
                            <div class="fw-semibold small">{{ $log->student->name }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $log->student->parent_name }} · {{ $log->student->parent_phone }}</div>
                        </td>
                        <td>
                            @if($log->channel === 'ai_call')
                                <span class="badge text-bg-primary"><i class="bi bi-telephone-fill me-1"></i>AI Voice Call</span>
                            @else
                                <span class="badge text-bg-info text-dark"><i class="bi bi-chat-dots-fill me-1"></i>AI Message</span>
                            @endif
                        </td>
                        <td><span class="badge text-bg-light border">{{ $log->attendance_status }}</span></td>
                        <td class="small" style="max-width: 360px;">
                            <div class="fw-semibold">{{ $log->outcome }}: <span class="fw-normal">{{ $log->parent_response }}</span></div>
                            @if($log->call_transcript)
                                <details class="mt-1">
                                    <summary class="text-primary small" style="cursor:pointer;">View AI Call Transcript</summary>
                                    <pre class="p-2 mt-1 rounded bg-light border small mb-0" style="white-space: pre-wrap; font-family: inherit;">{{ $log->call_transcript }}</pre>
                                </details>
                            @endif
                        </td>
                        <td class="small text-muted">
                            <div>{{ $log->initiator->name }}</div>
                            <div>{{ $log->created_at->format('M d, H:i') }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="edu-empty-state">No AI outreach logs recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('modals')
<div class="modal fade" id="aiOutreachModal" tabindex="-1" aria-labelledby="aiOutreachModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="{{ route('ai.outreach.store') }}" method="POST" data-loading-submit>
                @csrf
                <input type="hidden" name="student_id" id="modalStudentId">
                <input type="hidden" name="attendance_id" id="modalAttendanceId">
                <input type="hidden" name="channel" id="modalChannel">
                <input type="hidden" name="attendance_status" id="modalStatus">

                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="aiOutreachModalLabel">AI Parent Outreach</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="p-3 rounded-3 bg-light border mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-bold" id="modalStudentTitle">Student</div>
                            <div class="small text-muted" id="modalParentInfo">Parent</div>
                        </div>
                        <button type="button" id="speakDraftBtn" class="btn btn-sm btn-outline-primary edu-btn">
                            <i class="bi bi-volume-up-fill me-1"></i> Preview AI Voice Script
                        </button>
                    </div>

                    <div class="mb-3">
                        <label for="modalMessageContent" class="form-label small fw-semibold">AI Generated Message / Call Script</label>
                        <textarea name="message_content" id="modalMessageContent" rows="3" class="form-control" required></textarea>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="modalOutcome" class="form-label small fw-semibold">Call / Delivery Outcome</label>
                            <select name="outcome" id="modalOutcome" class="form-select">
                                <option value="Answered">Answered (Parent Spoke)</option>
                                <option value="Sent">Sent (Message Delivered)</option>
                                <option value="Callback Requested">Callback Requested</option>
                                <option value="Voicemail">Voicemail Left</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label for="modalParentResponse" class="form-label small fw-semibold">Parent Response / Remarks</label>
                            <input type="text" name="parent_response" id="modalParentResponse" class="form-control" placeholder="e.g., Parent confirmed student has fever and will attend tomorrow">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border edu-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="modalSubmitBtn" class="btn btn-edu-primary edu-btn" data-loading-text="Logging Outreach...">
                        Submit &amp; Log Response
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pageForm = document.getElementById('aiPageForm');
    const pageInput = document.getElementById('aiPageInput');
    const pageMessages = document.getElementById('aiPageMessages');
    const pageMicBtn = document.getElementById('aiPageMicBtn');

    if (pageForm && pageInput && pageMessages && window.eduRunAiQuery) {
        pageForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const q = pageInput.value;
            pageInput.value = '';
            window.eduRunAiQuery(q, pageMessages, false);
        });

        document.querySelectorAll('.js-page-ai-quick').forEach((btn) => {
            btn.addEventListener('click', () => {
                window.eduRunAiQuery(btn.getAttribute('data-query') || '', pageMessages, false);
                pageMessages.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        if (window.eduAttachVoiceMic) {
            window.eduAttachVoiceMic(pageMicBtn, pageInput, pageMessages);
        }
    }

    const modalEl = document.getElementById('aiOutreachModal');
    const modal = modalEl && window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;

    document.querySelectorAll('.js-open-outreach').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!modal) return;
            const channel = btn.getAttribute('data-channel');
            const isCall = channel === 'ai_call';
            const studentName = btn.getAttribute('data-student-name');
            const parentName = btn.getAttribute('data-parent-name');
            const parentPhone = btn.getAttribute('data-parent-phone');
            const status = btn.getAttribute('data-status');

            document.getElementById('modalStudentId').value = btn.getAttribute('data-student-id') || '';
            document.getElementById('modalAttendanceId').value = btn.getAttribute('data-attendance-id') || '';
            document.getElementById('modalChannel').value = channel;
            document.getElementById('modalStatus').value = status;
            document.getElementById('modalMessageContent').value = btn.getAttribute('data-draft') || '';
            document.getElementById('modalStudentTitle').textContent = `${studentName} (${status})`;
            document.getElementById('modalParentInfo').textContent = `${parentName} · ${parentPhone}`;
            document.getElementById('aiOutreachModalLabel').innerHTML = isCall
                ? '<i class="bi bi-telephone-fill text-primary me-2"></i>AI Voice Call &amp; Response Capture'
                : '<i class="bi bi-chat-dots-fill text-info me-2"></i>AI Parent Message';
            document.getElementById('modalOutcome').value = isCall ? 'Answered' : 'Sent';
            document.getElementById('modalParentResponse').value = isCall
                ? 'Parent confirmed reason and acknowledged marks update.'
                : 'Message delivered to parent contact.';
            document.getElementById('modalSubmitBtn').textContent = isCall
                ? 'Complete AI Call & Save Response'
                : 'Send AI Message & Log';

            modal.show();
        });
    });

    const speakDraftBtn = document.getElementById('speakDraftBtn');
    if (speakDraftBtn) {
        speakDraftBtn.addEventListener('click', () => {
            const txt = document.getElementById('modalMessageContent').value;
            if ('speechSynthesis' in window && txt) {
                window.speechSynthesis.cancel();
                window.speechSynthesis.speak(new SpeechSynthesisUtterance(txt));
            }
        });
    }
});
</script>
@endpush
