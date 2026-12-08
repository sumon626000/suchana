<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogueCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_publish_a_course(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin, 'admin');

        $payload = [
            'name_bn' => 'নতুন কোর্স', 'name_en' => 'New Course', 'level' => 'Level 2',
            'seats_total' => 30, 'seats_available' => 25, 'fee' => 0, 'is_active' => '1', 'sort_order' => 2,
        ];

        $this->get(route('admin.courses.create'))->assertOk();
        $this->post(route('admin.courses.store'), $payload)->assertRedirect(route('admin.courses.index'));
        $course = Course::query()->sole();
        $this->assertTrue($course->is_active);
        $this->get(route('courses.index'))->assertOk()->assertSee('New Course');

        $this->put(route('admin.courses.update', $course), array_replace($payload, [
            'name_en' => 'Updated Course', 'is_active' => '0',
        ]))->assertRedirect(route('admin.courses.index'));

        $this->assertFalse($course->fresh()->is_active);
        $this->get(route('courses.index'))->assertOk()->assertDontSee('Updated Course');
    }

    public function test_admin_can_create_update_and_publish_a_branch(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin, 'admin');

        $payload = [
            'name_bn' => 'নতুন শাখা', 'name_en' => 'New Branch', 'address' => 'Dhaka, Bangladesh',
            'map_url' => 'https://maps.google.com/?q=Dhaka', 'is_active' => '1', 'sort_order' => 1,
        ];

        $this->get(route('admin.branches.create'))->assertOk();
        $this->post(route('admin.branches.store'), $payload)->assertRedirect(route('admin.branches.index'));
        $branch = Branch::query()->sole();
        $this->assertTrue($branch->is_active);
        $this->get(route('branches.index'))->assertOk()->assertSee('New Branch');

        $this->put(route('admin.branches.update', $branch), array_replace($payload, [
            'name_en' => 'Updated Branch', 'is_active' => '0',
        ]))->assertRedirect(route('admin.branches.index'));

        $this->assertFalse($branch->fresh()->is_active);
        $this->get(route('branches.index'))->assertOk()->assertDontSee('Updated Branch');
    }
}
