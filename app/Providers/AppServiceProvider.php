<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Policies\AttendancePolicy;
use App\Policies\CorrectionRequestPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(Attendance::class, AttendancePolicy::class);
        Gate::policy(CorrectionRequest::class, CorrectionRequestPolicy::class);
    }
}
