<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_login_rejects_admin_accounts(): void
    {
        $admin = User::factory()->create([
            'username' => 'onlyadmin',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login'), [
            'login' => $admin->username,
            'password' => 'secret123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('login');
        $this->assertGuest('web');
        $this->assertGuest('admin');
    }

    public function test_admin_login_rejects_students(): void
    {
        $student = User::factory()->create([
            'username' => 'plainstudent',
            'role' => 'student',
            'is_active' => true,
            'password' => 'secret123',
        ]);

        $response = $this->post(route('admin.login'), [
            'login' => $student->username,
            'password' => 'secret123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('login');
        $this->assertGuest('admin');
        $this->assertGuest('web');
    }

    public function test_student_cannot_open_admin_panel(): void
    {
        $student = User::factory()->create([
            'username' => 'blockedstudent',
            'role' => 'student',
            'is_active' => true,
        ]);

        $response = $this->actingAs($student, 'web')->get(route('admin.dashboard'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($student, 'web');
    }

    public function test_admin_cannot_use_student_apply_via_web_guard(): void
    {
        $admin = User::factory()->create([
            'username' => 'nojumpadmin',
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Admin must not ride the web guard into student pages.
        $response = $this->actingAs($admin, 'web')->get(route('applications.create'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
    }

    public function test_admin_login_lands_on_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'username' => 'paneladmin',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'secret123',
        ]);

        $response = $this->post(route('admin.login'), [
            'login' => $admin->username,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
    }

    public function test_admin_and_student_can_stay_logged_in_together(): void
    {
        $admin = User::factory()->create([
            'username' => 'dualadmin',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'secret123',
        ]);
        $student = User::factory()->create([
            'username' => 'dualstudent',
            'role' => 'student',
            'is_active' => true,
            'password' => 'secret123',
        ]);

        $this->post(route('admin.login'), [
            'login' => $admin->username,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('login'), [
            'login' => $student->username,
            'password' => 'secret123',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticatedAs($student, 'web');

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('student.dashboard'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest('web');
        $this->assertAuthenticatedAs($admin, 'admin');

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_student_and_admin_login_attempts_are_rate_limited(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.42']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), ['login' => 'unknown-user', 'password' => 'incorrect'])
                ->assertSessionHasErrors('login');
        }

        $this->post(route('login'), ['login' => 'unknown-user', 'password' => 'incorrect'])
            ->assertTooManyRequests();

    }

    public function test_admin_login_attempts_are_rate_limited(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.43']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login'), ['login' => 'unknown-user', 'password' => 'incorrect'])
                ->assertSessionHasErrors('login');
        }

        $this->post(route('admin.login'), ['login' => 'unknown-user', 'password' => 'incorrect'])
            ->assertTooManyRequests();
    }

    public function test_public_site_shows_student_menu_not_admin_chip_when_only_admin_logged_in(): void
    {
        $admin = User::factory()->create([
            'username' => 'siteadmin',
            'name' => 'System Admin',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('home'));

        $response->assertOk();
        $response->assertSee('অ্যাডমিন প্যানেল', false);
        $response->assertSee(route('admin.dashboard'), false);
        $response->assertDontSee('>আমার ড্যাশবোর্ড<', false);
        $response->assertDontSee(route('student.dashboard'), false);
        $response->assertSee('লগইন', false);
    }

    public function test_student_public_menu_uses_student_dashboard(): void
    {
        $student = User::factory()->create([
            'username' => 'menustudent',
            'role' => 'student',
            'is_active' => true,
        ]);

        $response = $this->actingAs($student, 'web')->get(route('home'));

        $response->assertOk();
        $response->assertSee('আমার ড্যাশবোর্ড', false);
        $response->assertSee(route('student.dashboard'), false);
        $response->assertDontSee(route('admin.dashboard'), false);
    }
}
