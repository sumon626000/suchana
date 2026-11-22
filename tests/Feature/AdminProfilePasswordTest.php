<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_own_password(): void
    {
        $admin = User::factory()->create([
            'username' => 'pwdadmin',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'oldpass1',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.profile.password.edit'))
            ->assertOk()
            ->assertSee('পাসওয়ার্ড পরিবর্তন', false)
            ->assertSee('ইমেইল পরিবর্তন', false);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.profile.password'), [
            'current_password' => 'oldpass1',
            'password' => 'newpass9',
            'password_confirmation' => 'newpass9',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('newpass9', $admin->password));
    }

    public function test_admin_can_change_own_email(): void
    {
        $admin = User::factory()->create([
            'username' => 'mailadmin',
            'email' => 'old@suchana.test',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'secret12',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.profile.email'), [
            'email' => 'new@suchana.test',
            'current_password' => 'secret12',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame('new@suchana.test', $admin->fresh()->email);
    }

    public function test_admin_email_change_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'taken@suchana.test',
            'role' => 'student',
        ]);

        $admin = User::factory()->create([
            'username' => 'dupadmin',
            'email' => 'admin@suchana.test',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'secret12',
        ]);

        $this->actingAs($admin, 'admin')->post(route('admin.profile.email'), [
            'email' => 'taken@suchana.test',
            'current_password' => 'secret12',
        ])->assertSessionHasErrorsIn('email', ['email']);

        $this->assertSame('admin@suchana.test', $admin->fresh()->email);
    }
}
