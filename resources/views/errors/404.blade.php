@extends('layouts.auth')

@section('title', '404 Not Found — EduTrack ERP')

@section('content')
<div class="edu-auth-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="edu-glass-card p-5 text-center">
                    <div class="edu-stat-icon bg-primary bg-opacity-10 text-primary mx-auto mb-3" style="width: 68px; height: 68px; font-size: 2rem;">
                        <i class="bi bi-compass"></i>
                    </div>
                    <span class="badge text-bg-primary mb-2">HTTP 404 · Page Not Found</span>
                    <h1 class="h3 fw-bold mb-2">Resource Not Found</h1>
                    <p class="text-muted mb-4">
                        The EduTrack page or record you requested could not be found.
                    </p>
                    <a href="{{ route('home') }}" class="btn btn-edu-primary edu-btn px-4">
                        <i class="bi bi-house-door me-2"></i>Go to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
