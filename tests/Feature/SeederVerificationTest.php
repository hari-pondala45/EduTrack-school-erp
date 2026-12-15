<?php

namespace Tests\Feature;

use App\Enums\CorrectionStatus;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\DecisionLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_both_schools_and_demo_workflows(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, School::count());
        $this->assertSame(4, SchoolClass::count());
        $this->assertSame(6, User::count());
        $this->assertSame(24, Student::count());
        $this->assertSame(120, Attendance::count());

        $this->assertGreaterThanOrEqual(2, CorrectionRequest::where('status', CorrectionStatus::Pending)->count());
        $this->assertGreaterThanOrEqual(2, CorrectionRequest::where('status', CorrectionStatus::Approved)->count());
        $this->assertGreaterThanOrEqual(2, CorrectionRequest::where('status', CorrectionStatus::Rejected)->count());
        $this->assertGreaterThanOrEqual(4, DecisionLog::count());

        $this->post(route('login.submit'), [
            'email' => 'principal.sunrise@edutrack.test',
            'password' => 'Password@123',
        ])->assertRedirect(route('principal.dashboard'));

        $this->get(route('principal.dashboard'))->assertOk()->assertSee('Sunrise Public School');
        $this->get(route('principal.requests.index'))->assertOk();
        $this->get(route('principal.audit.index'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'email' => 'teacher.sunrise@edutrack.test',
            'password' => 'Password@123',
        ])->assertRedirect(route('teacher.dashboard'));

        $this->get(route('teacher.dashboard'))->assertOk()->assertSee('Sunrise Public School');
        $this->get(route('teacher.attendance.index'))->assertOk();
        $this->get(route('teacher.corrections.create'))->assertOk();
        $this->get(route('teacher.corrections.index'))->assertOk();
    }
}
