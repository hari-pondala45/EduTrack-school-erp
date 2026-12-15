@extends('layouts.auth')

@section('title', '403 Access Denied — EduTrack ERP')

@section('content')
<div class="edu-auth-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="edu-glass-card p-5 text-center">
                    <div class="edu-stat-icon bg-danger bg-opacity-10 text-danger mx-auto mb-3" style="width: 68px; height: 68px; font-size: 2rem;">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <span class="badge text-bg-danger mb-2">HTTP 403 · Access Denied</span>
                    <h1 class="h3 fw-bold mb-2">Unauthorized Access Blocked</h1>
                    <p class="text-muted mb-4">
                        {{ $exception->getMessage() ?: 'Your account does not have permission to access this school, class, or workflow action.' }}
                    </p>
                    <a href="{{ route('home') }}" class="btn btn-edu-primary edu-btn px-4">
                        <i class="bi bi-arrow-left me-2"></i>Return to My Workspace
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
