<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplyPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_open_apply_page(): void
    {
        $student = User::factory()->create([
            'username' => 'applystu',
            'role' => 'student',
            'is_active' => true,
        ]);

        $course = Course::create([
            'name_bn' => 'টেস্ট কোর্স',
            'name_en' => 'Test Course',
            'level' => 'Level 2',
            'duration_bn' => '৩ মাস',
            'duration_en' => '3 months',
            'seats_total' => 40,
            'seats_available' => 40,
            'fee' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($student)->get(route('applications.create', ['course' => $course->id]));

        $response->assertOk();
        $response->assertSee('ভর্তির আবেদন', false);
        $response->assertSee('<option value="'.$course->id.'" selected>', false);
    }

    public function test_public_course_details_hide_inactive_courses_and_active_course_can_prefill_application(): void
    {
        $active = Course::create([
            'name_bn' => 'Active Course', 'name_en' => 'Active Course', 'level' => 'Level 2',
            'seats_total' => 20, 'seats_available' => 20, 'is_active' => true, 'sort_order' => 1,
        ]);
        $inactive = Course::create([
            'name_bn' => 'Inactive Course', 'name_en' => 'Inactive Course', 'level' => 'Level 2',
            'seats_total' => 20, 'seats_available' => 20, 'is_active' => false, 'sort_order' => 2,
        ]);
        $student = User::factory()->create(['username' => 'activecourse', 'role' => 'student', 'is_active' => true]);

        $this->get(route('courses.index'))->assertOk()->assertSee('Active Course')->assertDontSee('Inactive Course');
        $this->get(route('courses.show', $active))->assertOk();
        $this->get(route('courses.show', $inactive))->assertNotFound();
        $this->actingAs($student)->get(route('applications.create', ['course' => $active->id]))
            ->assertOk()->assertSee('<option value="'.$active->id.'" selected>', false);
        $this->actingAs($student)->get(route('applications.create', ['course' => $inactive->id]))
            ->assertOk()->assertDontSee('<option value="'.$inactive->id.'" selected>', false);
    }

    public function test_application_rejects_batch_from_another_course(): void
    {
        $firstCourse = Course::create([
            'name_bn' => 'First Course', 'name_en' => 'First Course', 'level' => 'Level 2',
            'seats_total' => 20, 'seats_available' => 20, 'is_active' => true, 'sort_order' => 1,
        ]);
        $secondCourse = Course::create([
            'name_bn' => 'Second Course', 'name_en' => 'Second Course', 'level' => 'Level 2',
            'seats_total' => 20, 'seats_available' => 20, 'is_active' => true, 'sort_order' => 2,
        ]);
        $batch = Batch::create([
            'course_id' => $secondCourse->id, 'name_bn' => 'Second Batch', 'name_en' => 'Second Batch',
            'seats' => 20, 'is_active' => true,
        ]);
        $student = User::factory()->create(['username' => 'batchstudent', 'role' => 'student', 'is_active' => true]);

        $this->actingAs($student)->post(route('applications.store'), [
            'course_id' => $firstCourse->id,
            'batch_id' => $batch->id,
        ])->assertSessionHasErrors('batch_id');
    }

    public function test_admin_on_admin_guard_is_guest_on_apply_page(): void
    {
        $admin = User::factory()->create([
            'username' => 'applyadmin',
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Admin session does not count as web login — apply requires student auth.
        $response = $this->actingAs($admin, 'admin')->get(route('applications.create', ['course' => 1]));

        $response->assertRedirect(route('login'));
    }
}
