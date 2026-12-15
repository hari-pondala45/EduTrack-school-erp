<?php

use App\Enums\UserRole;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AiOutreachController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Principal\ApprovalController;
use App\Http\Controllers\Principal\AttendanceOverviewController;
use App\Http\Controllers\Principal\AuditLogController;
use App\Http\Controllers\Principal\PrincipalDashboardController;
use App\Http\Controllers\Teacher\AttendanceController;
use App\Http\Controllers\Teacher\CorrectionRequestController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return match (Auth::user()->role) {
        UserRole::Principal => redirect()->route('principal.dashboard'),
        UserRole::Teacher => redirect()->route('teacher.dashboard'),
    };
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/ai-assistant', [AiOutreachController::class, 'index'])->name('ai.index');
    Route::post('/ai-assistant/outreach', [AiOutreachController::class, 'store'])->name('ai.outreach.store');
    Route::post('/ai-assistant/query', [AiAssistantController::class, 'query'])->name('ai.query');
});

Route::middleware(['auth', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function (): void {
        Route::get('/dashboard', TeacherDashboardController::class)->name('dashboard');
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/mark', [AttendanceController::class, 'mark'])->name('attendance.mark');
        Route::post('/attendance/mark', [AttendanceController::class, 'storeDaily'])->name('attendance.storeDaily');
        Route::get('/attendance/lookup', [AttendanceController::class, 'lookup'])->name('attendance.lookup');

        Route::get('/corrections', [CorrectionRequestController::class, 'index'])->name('corrections.index');
        Route::get('/corrections/create', [CorrectionRequestController::class, 'create'])->name('corrections.create');
        Route::post('/corrections', [CorrectionRequestController::class, 'store'])->name('corrections.store');
    });

Route::middleware(['auth', 'role:principal'])
    ->prefix('principal')
    ->name('principal.')
    ->group(function (): void {
        Route::get('/dashboard', PrincipalDashboardController::class)->name('dashboard');
        Route::get('/attendance', [AttendanceOverviewController::class, 'index'])->name('attendance.index');
        Route::get('/requests', [ApprovalController::class, 'index'])->name('requests.index');
        Route::get('/requests/{correctionRequest}', [ApprovalController::class, 'show'])->name('requests.show');
        Route::post('/requests/{correctionRequest}/approve', [ApprovalController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{correctionRequest}/reject', [ApprovalController::class, 'reject'])->name('requests.reject');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });
