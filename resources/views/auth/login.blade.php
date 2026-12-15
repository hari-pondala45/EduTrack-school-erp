@extends('layouts.auth')

@section('title', 'Sign In — EduTrack School ERP')

@section('content')
<div class="edu-auth-wrapper">
    <div class="container">
        <div class="row align-items-center justify-content-center g-5">
            <!-- Left Hero & Lightweight CSS 3D Floating Visual -->
            <div class="col-lg-6 text-white d-none d-lg-block">
                <span class="badge rounded-pill bg-primary bg-opacity-25 text-info border border-info border-opacity-25 px-3 py-2 mb-3">
                    <i class="bi bi-shield-lock-fill me-1"></i> Multi-School ERP Governance
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    EduTrack Attendance &amp; Approval Suite
                </h1>
                <p class="text-white-50 fs-6 mb-4" style="max-width: 500px;">
                    Enterprise-grade attendance correction workflow with strict school &amp; class isolation, atomic row-locked approvals, and an immutable audit trail.
                </p>

                <div id="edu3dStage" class="edu-3d-stage" aria-hidden="true">
                    <div id="edu3dCluster" class="edu-3d-cluster">
                        <div class="edu-3d-ring"></div>
                        <div class="edu-3d-prism">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="badge bg-white bg-opacity-25 text-white">LIVE WORKFLOW</span>
                                <i class="bi bi-check2-all fs-4 text-info"></i>
                            </div>
                            <div>
                                <div class="small text-white-50 mb-1">Atomic Approval Engine</div>
                                <div class="fw-bold fs-5">Row-Locked Integrity</div>
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <span class="badge bg-danger bg-opacity-75">Absent</span>
                                    <i class="bi bi-arrow-right text-white"></i>
                                    <span class="badge bg-success bg-opacity-75">Present</span>
                                </div>
                            </div>
                        </div>
                        <div class="edu-3d-cube-sm">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div class="edu-3d-pill-sm">
                            <i class="bi bi-shield-check text-success me-1"></i>
                            100% School Scoped
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Login Form Card -->
            <div class="col-lg-5 col-md-8">
                <div class="edu-glass-card p-4 p-md-5">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="edu-brand-mark">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div>
                            <h2 class="h4 fw-bold mb-0">Welcome to EduTrack</h2>
                            <p class="text-muted small mb-0">Sign in to your school workspace</p>
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success border-0 small py-2 mb-3">
                            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger border-0 small py-2 mb-3" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('login.submit') }}" method="POST" data-loading-submit>
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold small">School Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-envelope text-muted"></i>
                                </span>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    class="form-control border-start-0 @error('email') is-invalid @enderror"
                                    placeholder="name@edutrack.test"
                                    required
                                    autofocus
                                    autocomplete="email"
                                >
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-lock text-muted"></i>
                                </span>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control border-start-0 border-end-0"
                                    placeholder="Enter your password"
                                    required
                                    autocomplete="current-password"
                                >
                                <button type="button" id="togglePasswordVisibility" class="btn btn-light border border-start-0" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                <label class="form-check-label small text-muted" for="remember">
                                    Keep me signed in
                                </label>
                            </div>
                            <span class="small text-muted">Demo Pass: <code>Password@123</code></span>
                        </div>

                        <button type="submit" class="btn btn-edu-primary w-100 py-2.5 edu-btn" data-loading-text="Signing in...">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Portal
                        </button>
                    </form>

                    <hr class="my-4">

                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold text-uppercase text-muted" style="letter-spacing: 0.05em;">
                                Quick Demo Accounts
                            </span>
                            <span class="badge text-bg-light border small">Click to autofill</span>
                        </div>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <button type="button" class="edu-demo-btn w-100" data-demo-email="principal.sunrise@edutrack.test" data-demo-password="Password@123">
                                    <div class="fw-bold small text-primary">Sunrise Principal</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">principal.sunrise@edutrack.test</div>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button type="button" class="edu-demo-btn w-100" data-demo-email="teacher.sunrise@edutrack.test" data-demo-password="Password@123">
                                    <div class="fw-bold small text-dark">Sunrise Teacher (10-A)</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">teacher.sunrise@edutrack.test</div>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button type="button" class="edu-demo-btn w-100" data-demo-email="principal.greenvalley@edutrack.test" data-demo-password="Password@123">
                                    <div class="fw-bold small text-indigo" style="color:#4f46e5;">Green Valley Principal</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">principal.greenvalley@edutrack.test</div>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button type="button" class="edu-demo-btn w-100" data-demo-email="teacher.greenvalley@edutrack.test" data-demo-password="Password@123">
                                    <div class="fw-bold small text-dark">Green Valley Teacher (9-A)</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">teacher.greenvalley@edutrack.test</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
