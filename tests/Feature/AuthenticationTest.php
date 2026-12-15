<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchoolFixture;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesSchoolFixture;
    use RefreshDatabase;

    public function test_teacher_can_log_in_and_is_redirected_to_teacher_dashboard(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->post(route('login.submit'), [
            'email' => $fixture['teacherA1']->email,
            'password' => 'Password@123',
        ]);

        $response->assertRedirect(route('teacher.dashboard'));
        $this->assertAuthenticatedAs($fixture['teacherA1']);
    }

    public function test_principal_can_log_in_and_is_redirected_to_principal_dashboard(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->post(route('login.submit'), [
            'email' => $fixture['principalA']->email,
            'password' => 'Password@123',
        ]);

        $response->assertRedirect(route('principal.dashboard'));
        $this->assertAuthenticatedAs($fixture['principalA']);
    }

    public function test_invalid_credentials_fail_authentication(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->from(route('login'))->post(route('login.submit'), [
            'email' => $fixture['teacherA1']->email,
            'password' => 'WrongPassword',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unauthorized_users_cannot_access_protected_routes(): void
    {
        $this->get(route('teacher.dashboard'))->assertRedirect(route('login'));
        $this->get(route('teacher.attendance.index'))->assertRedirect(route('login'));
        $this->get(route('teacher.corrections.create'))->assertRedirect(route('login'));
        $this->get(route('principal.dashboard'))->assertRedirect(route('login'));
        $this->get(route('principal.requests.index'))->assertRedirect(route('login'));
        $this->get(route('principal.audit.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $fixture = $this->seedSchoolFixture();

        $response = $this->actingAs($fixture['teacherA1'])->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
