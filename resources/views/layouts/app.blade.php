<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'EduTrack School ERP')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
@php
    $authUser = auth()->user();
    $school = $authUser?->school;
@endphp

<div class="edu-shell">
    <div id="eduSidebarBackdrop" class="edu-sidebar-backdrop"></div>

    <aside id="eduSidebar" class="edu-sidebar" aria-label="Primary Sidebar Navigation">
        <div class="edu-sidebar-brand d-flex align-items-center justify-content-between">
            <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-decoration-none text-white">
                <div class="edu-brand-mark">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div>
                    <div class="fw-bold fs-5 lh-1">EduTrack</div>
                    <small class="text-white-50" style="font-size: 0.72rem;">School ERP Portal</small>
                </div>
            </a>
            <button id="eduSidebarClose" type="button" class="btn btn-sm btn-outline-light d-lg-none" aria-label="Close navigation">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        @if($school)
            <div class="edu-school-pill">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25">
                        {{ $school->code }}
                    </span>
                    <span class="small text-white-50">{{ $authUser->role->label() }}</span>
                </div>
                <div class="fw-semibold text-white small text-truncate">{{ $school->name }}</div>
                @if($school->city)
                    <div class="text-white-50" style="font-size: 0.72rem;">
                        <i class="bi bi-geo-alt me-1"></i>{{ $school->city }}
                    </div>
                @endif
            </div>
        @endif

        <nav class="edu-nav">
            @if($authUser?->isTeacher())
                <div class="edu-nav-label">Teacher Workspace</div>
                <a href="{{ route('teacher.dashboard') }}" class="edu-nav-link {{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('teacher.attendance.index') }}" class="edu-nav-link {{ request()->routeIs('teacher.attendance.index') ? 'active' : '' }}">
                    <i class="bi bi-calendar2-check-fill"></i>
                    <span>Class Attendance</span>
                </a>
                <a href="{{ route('teacher.attendance.mark') }}" class="edu-nav-link {{ request()->routeIs('teacher.attendance.mark') ? 'active' : '' }}">
                    <i class="bi bi-check2-square"></i>
                    <span>Mark Attendance</span>
                </a>
                <a href="{{ route('teacher.corrections.create') }}" class="edu-nav-link {{ request()->routeIs('teacher.corrections.create') ? 'active' : '' }}">
                    <i class="bi bi-pencil-square"></i>
                    <span>New Correction</span>
                </a>
                <a href="{{ route('teacher.corrections.index') }}" class="edu-nav-link {{ request()->routeIs('teacher.corrections.index') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    <span>My Requests</span>
                </a>
                <div class="edu-nav-label">AI Intelligence</div>
                <a href="{{ route('ai.index') }}" class="edu-nav-link {{ request()->routeIs('ai.*') ? 'active' : '' }}">
                    <i class="bi bi-robot"></i>
                    <span>AI Outreach &amp; Marks</span>
                </a>
            @elseif($authUser?->isPrincipal())
                <div class="edu-nav-label">Principal Governance</div>
                <a href="{{ route('principal.dashboard') }}" class="edu-nav-link {{ request()->routeIs('principal.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Overview Dashboard</span>
                </a>
                <a href="{{ route('principal.attendance.index') }}" class="edu-nav-link {{ request()->routeIs('principal.attendance.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar2-week-fill"></i>
                    <span>Daily Attendance</span>
                </a>
                <a href="{{ route('principal.requests.index') }}" class="edu-nav-link {{ request()->routeIs('principal.requests.*') ? 'active' : '' }}">
                    <i class="bi bi-inboxes-fill"></i>
                    <span>Approval Queue</span>
                </a>
                <a href="{{ route('principal.audit.index') }}" class="edu-nav-link {{ request()->routeIs('principal.audit.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i>
                    <span>Audit History</span>
                </a>
                <div class="edu-nav-label">AI Intelligence</div>
                <a href="{{ route('ai.index') }}" class="edu-nav-link {{ request()->routeIs('ai.*') ? 'active' : '' }}">
                    <i class="bi bi-robot"></i>
                    <span>AI Outreach &amp; Marks</span>
                </a>
            @endif
        </nav>

        @if($authUser)
            <div class="edu-sidebar-footer">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="edu-avatar bg-primary text-white">
                        {{ strtoupper(substr($authUser->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="fw-semibold text-white small text-truncate">{{ $authUser->name }}</div>
                        <div class="text-white-50 text-truncate" style="font-size: 0.72rem;">{{ $authUser->email }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100 edu-btn">
                        <i class="bi bi-box-arrow-right me-1"></i> Sign Out
                    </button>
                </form>
            </div>
        @endif
    </aside>

    <div class="edu-main">
        <header class="edu-topbar d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button id="eduSidebarToggle" type="button" class="btn btn-light border d-lg-none" aria-label="Open navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="h5 fw-bold mb-0 text-truncate">@yield('page-title', 'Dashboard')</h1>
                    <p class="text-muted small mb-0 text-truncate">@yield('page-subtitle', 'Isolated School Attendance & Approval Workflow')</p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                @if($school)
                    <span class="badge rounded-pill text-bg-light border px-3 py-2 d-none d-md-inline-flex align-items-center gap-2">
                        <i class="bi bi-building-lock text-primary"></i>
                        <span class="fw-semibold text-dark">{{ $school->name }}</span>
                    </span>
                @endif
                @yield('topbar-actions')
            </div>
        </header>

        <main class="edu-content">
            @if(session('success'))
                <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('modals')

@if($authUser)
    <!-- Floating EduTrack AI Chat & Voice Copilot -->
    <button type="button" id="eduAiFab" class="edu-ai-fab" aria-label="Open EduTrack AI Chat and Voice Assistant" title="EduTrack AI Chat & Voice">
        <i class="bi bi-stars fs-5"></i>
        <span class="d-none d-sm-inline">AI Voice</span>
    </button>

    <div id="eduAiPanel" class="edu-ai-panel d-none" role="dialog" aria-label="EduTrack AI Copilot" data-query-url="{{ route('ai.query') }}">
        <div class="edu-ai-panel-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="edu-ai-orb"><i class="bi bi-robot"></i></span>
                <div>
                    <div class="fw-bold small text-white">EduTrack AI Copilot</div>
                    <div class="text-white-50" style="font-size: 0.7rem;">Chat &amp; Voice · School Scoped</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button type="button" id="eduAiSpeakToggle" class="btn btn-sm btn-outline-light border-0" title="Toggle voice readout">
                    <i class="bi bi-volume-up-fill"></i>
                </button>
                <button type="button" id="eduAiClose" class="btn btn-sm btn-outline-light border-0" aria-label="Close AI Copilot">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <div id="eduAiMessages" class="edu-ai-messages">
            <div class="edu-ai-bubble edu-ai-bubble-bot">
                <div class="fw-semibold mb-1">Hi {{ $authUser->name }}!</div>
                <div class="small">Tap the <strong>Mic</strong> and say <em>"Give me student details"</em> or <em>"Who is absent today?"</em>, or type below.</div>
                <div class="d-flex flex-wrap gap-1 mt-2">
                    <button type="button" class="btn btn-xs btn-light border js-ai-quick" data-query="Who is absent today?">Who is absent?</button>
                    <button type="button" class="btn btn-xs btn-light border js-ai-quick" data-query="Show pending requests">Pending requests</button>
                    <button type="button" class="btn btn-xs btn-light border js-ai-quick" data-query="Show attendance marks">Marks overview</button>
                </div>
            </div>
        </div>

        <form id="eduAiForm" class="edu-ai-input-bar">
            <button type="button" id="eduAiMicBtn" class="btn btn-light border edu-ai-mic-btn" title="Tap to speak">
                <i class="bi bi-mic-fill"></i>
            </button>
            <input type="text" id="eduAiInput" class="form-control form-control-sm" placeholder="Ask about a student, marks, or absentees..." autocomplete="off">
            <button type="submit" class="btn btn-edu-primary btn-sm px-3" aria-label="Send query">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
@endif

<!-- Toast Notification Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    @if(session('success'))
        <div class="toast edu-auto-toast align-items-center text-bg-success border-0 shadow-lg" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body fw-medium">
                    <i class="bi bi-check2-circle me-2"></i>{{ session('success') }}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="toast edu-auto-toast align-items-center text-bg-danger border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body fw-medium">
                    <i class="bi bi-shield-exclamation me-2"></i>{{ session('error') }}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
