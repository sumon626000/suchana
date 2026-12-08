<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdmissionCompletenessAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tracking_requires_application_number_and_phone_and_hides_applicant_name(): void
    {
        $course = Course::create([
            'name_bn' => 'Course', 'name_en' => 'Course', 'level' => 'Level 2',
            'seats_total' => 10, 'seats_available' => 10, 'is_active' => true,
        ]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $application = Application::create([
            'user_id' => $student->id, 'course_id' => $course->id, 'application_no' => 'SMTTI-2026-TRACK001',
            'full_name' => 'Private Applicant Name', 'nid' => '123456789', 'mobile' => '01712345678',
            'email' => 'private@example.test', 'status' => 'pending',
        ]);

        $this->post(route('track.post'), [
            'application_no' => $application->application_no,
            'mobile' => '01712345678',
        ])->assertOk()->assertSee($application->application_no)->assertDontSee('Private Applicant Name');

        $this->post(route('track.post'), [
            'application_no' => $application->application_no,
            'mobile' => '01700000000',
        ])->assertOk()->assertDontSee('badge-pending');
    }

    public function test_private_application_documents_are_downloadable_only_by_the_owner_or_admin(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('applications/1/passport.png', 'private-file');

        $course = Course::create([
            'name_bn' => 'Course', 'name_en' => 'Course', 'level' => 'Level 2',
            'seats_total' => 10, 'seats_available' => 10, 'is_active' => true,
        ]);
        $owner = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $application = Application::create([
            'user_id' => $owner->id, 'course_id' => $course->id, 'application_no' => 'SMTTI-2026-DOC00001',
            'full_name' => 'Owner', 'nid' => '123456789', 'mobile' => '01712345678', 'status' => 'pending',
            'document_paths' => ['passport_photo' => 'applications/1/passport.png'],
        ]);

        $this->actingAs($owner)->get(route('applications.documents.student-download', [$application, 'passport_photo']))
            ->assertOk();
        $this->actingAs($other)->get(route('applications.documents.student-download', [$application, 'passport_photo']))
            ->assertForbidden();
        $this->actingAs($owner)->get(route('applications.documents.student-download', [$application, 'nid']))
            ->assertNotFound();
    }
}
