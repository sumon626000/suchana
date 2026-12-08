<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentDashboardSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_and_application_details_are_scoped_to_the_signed_in_student(): void
    {
        $course = Course::create([
            'name_bn' => 'Public Course', 'name_en' => 'Public Course', 'level' => 'Level 2',
            'seats_total' => 20, 'seats_available' => 20, 'is_active' => true,
        ]);
        $owner = User::factory()->create(['username' => 'applicationowner', 'role' => 'student', 'is_active' => true]);
        $other = User::factory()->create(['username' => 'otherstudent', 'role' => 'student', 'is_active' => true]);
        $trainer = User::factory()->create(['username' => 'assignedtrainer', 'role' => 'trainer', 'is_active' => true]);

        $application = Application::create([
            'user_id' => $owner->id, 'course_id' => $course->id, 'application_no' => 'APP-OWNER-1',
            'full_name' => 'Owner Student', 'nid' => '123456789', 'mobile' => '01712345678',
            'email' => 'owner@example.test', 'district' => 'Dhaka', 'thana' => 'Mirpur',
            'bank_name' => 'Bank', 'bank_account' => '123456', 'bank_branch' => 'Mirpur', 'status' => 'pending',
        ]);

        $this->actingAs($owner)->get(route('student.dashboard'))->assertOk()->assertSee('APP-OWNER-1');
        $this->actingAs($owner)->get(route('applications.show', $application))->assertOk()->assertSee('Owner Student');
        $this->actingAs($other)->get(route('student.dashboard'))->assertOk()->assertDontSee('APP-OWNER-1');
        $this->actingAs($other)->get(route('applications.show', $application))->assertForbidden();
        $this->actingAs($trainer)->get(route('applications.show', $application))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.applications.show', $application))->assertRedirect(route('admin.login'));
    }

    public function test_student_can_update_profile_and_photo_but_not_change_username(): void
    {
        Storage::fake('public');
        $student = User::factory()->create([
            'username' => 'fixedusername', 'role' => 'student', 'is_active' => true,
            'name' => 'Old Name', 'email' => 'old@example.test', 'mobile' => '01711111111',
        ]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()->assertSee('fixedusername')->assertSee(route('student.profile'));
        $this->actingAs($student)->get(route('student.profile'))->assertOk()->assertSee('name="photo_file"', false);
        $this->actingAs($student)->post(route('student.profile.update'), [
            'name' => 'Updated Name', 'mobile' => '01722222222', 'email' => 'updated@example.test',
            'username' => 'changedusername', 'photo_file' => UploadedFile::fake()->image('profile.png'),
        ])->assertRedirect()->assertSessionHas('success');

        $student->refresh();
        $this->assertSame('fixedusername', $student->username);
        $this->assertSame('Updated Name', $student->name);
        $this->assertSame('updated@example.test', $student->email);
        $this->assertNotNull($student->photo);
        Storage::disk('public')->assertExists($student->photo);
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()->assertSee('Updated Name');
    }
}
