<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attendance;
use App\Models\AttendanceRevision;
use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_trainer_can_only_mark_approved_students_in_their_assigned_batch_and_corrections_are_logged(): void
    {
        $trainer = User::factory()->create(['role' => 'trainer', 'is_active' => true]);
        $otherTrainer = User::factory()->create(['role' => 'trainer', 'is_active' => true]);
        $course = $this->createCourse('Authorized course');
        $otherCourse = $this->createCourse('Other course');
        $batch = $this->createBatch($course, $trainer);
        $otherBatch = $this->createBatch($course, $otherTrainer);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $outOfScopeStudent = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $this->enroll($student, $course, $batch, 'approved');
        $this->enroll($outOfScopeStudent, $course, $otherBatch, 'approved');

        $this->actingAs($trainer)->get(route('attendance.index', ['course' => $course->id, 'batch' => $batch->id]))
            ->assertOk()->assertSee($student->name)->assertDontSee($outOfScopeStudent->name);
        $this->get(route('trainer.dashboard'))->assertOk()->assertSee($batch->name_bn);
        $this->actingAs($trainer)->get(route('attendance.index', ['course' => $otherCourse->id]))
            ->assertForbidden();

        $payload = [
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'date' => today()->toDateString(),
            'marks' => [$outOfScopeStudent->id => 'present'],
        ];
        $this->actingAs($trainer)->post(route('attendance.store'), $payload)->assertForbidden();

        $payload['marks'] = [$student->id => 'present'];
        $this->actingAs($trainer)->post(route('attendance.store'), $payload)->assertRedirect();
        $attendance = Attendance::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('present', $attendance->status);

        $payload['marks'] = [$student->id => 'late'];
        $this->actingAs($trainer)->post(route('attendance.store'), $payload)->assertRedirect();
        $this->assertSame('late', $attendance->fresh()->status);
        $this->assertSame(1, AttendanceRevision::query()->where('attendance_id', $attendance->id)->count());
    }

    public function test_student_cannot_check_in_for_a_course_or_batch_they_are_not_enrolled_in(): void
    {
        $trainer = User::factory()->create(['role' => 'trainer', 'is_active' => true]);
        $course = $this->createCourse('QR course');
        $batch = $this->createBatch($course, $trainer);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $expires = now()->addMinutes(5)->timestamp;
        $payload = $course->id.'|'.$batch->id.'|'.today()->toDateString().'|'.$expires.'|'.$trainer->id;
        $signature = hash_hmac('sha256', $payload, (string) config('app.key'));
        $token = rtrim(strtr(base64_encode($payload.'|'.$signature), '+/', '-_'), '=');

        $this->actingAs($student)->post(route('attendance.scan.store'), ['token' => $token])
            ->assertForbidden();
        $this->assertSame(0, Attendance::query()->count());
    }

    public function test_qr_check_in_is_for_assigned_batch_enrollment_and_cannot_be_replayed(): void
    {
        $trainer = User::factory()->create(['role' => 'trainer', 'is_active' => true]);
        $course = $this->createCourse('QR course');
        $batch = $this->createBatch($course, $trainer);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $this->enroll($student, $course, $batch, 'approved');

        $this->actingAs($trainer)->get(route('attendance.qr', [
            'course' => $course->id,
            'batch' => $batch->id,
            'date' => today()->toDateString(),
        ]))->assertOk()->assertHeader('Content-Type', 'image/png');

        $expires = now()->addMinutes(5)->timestamp;
        $payload = $course->id.'|'.$batch->id.'|'.today()->toDateString().'|'.$expires.'|'.$trainer->id;
        $signature = hash_hmac('sha256', $payload, (string) config('app.key'));
        $token = rtrim(strtr(base64_encode($payload.'|'.$signature), '+/', '-_'), '=');

        $this->actingAs($student)->post(route('attendance.scan.store'), ['token' => $token])->assertRedirect();
        $this->post(route('attendance.scan.store'), ['token' => $token])->assertRedirect();
        $this->assertSame(1, Attendance::query()->where('student_id', $student->id)->count());

        $expired = now()->subMinute()->timestamp;
        $expiredPayload = $course->id.'|'.$batch->id.'|'.today()->toDateString().'|'.$expired.'|'.$trainer->id;
        $expiredToken = rtrim(strtr(base64_encode($expiredPayload.'|'.hash_hmac('sha256', $expiredPayload, (string) config('app.key'))), '+/', '-_'), '=');
        $this->post(route('attendance.scan.store'), ['token' => $expiredToken])->assertRedirect();
        $this->assertSame(1, Attendance::query()->where('student_id', $student->id)->count());
    }

    public function test_trainer_attendance_report_and_csv_are_limited_to_the_selected_assigned_batch(): void
    {
        $trainer = User::factory()->create(['role' => 'trainer', 'is_active' => true]);
        $otherTrainer = User::factory()->create(['role' => 'trainer', 'is_active' => true]);
        $course = $this->createCourse('Report course');
        $batch = $this->createBatch($course, $trainer);
        $otherBatch = $this->createBatch($course, $otherTrainer);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $otherStudent = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $this->enroll($student, $course, $batch, 'approved');
        $this->enroll($otherStudent, $course, $otherBatch, 'approved');

        Attendance::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'batch_id' => $batch->id,
            'date' => today(), 'status' => 'present', 'method' => 'manual',
        ]);
        Attendance::create([
            'student_id' => $otherStudent->id, 'course_id' => $course->id, 'batch_id' => $otherBatch->id,
            'date' => today(), 'status' => 'absent', 'method' => 'manual',
        ]);

        $report = $this->actingAs($trainer)->get(route('trainer.attendance.report', ['batch' => $batch->id]))
            ->assertOk();
        $this->assertCount(1, $report->viewData('summary'));
        $report->assertSee($student->name)->assertDontSee($otherStudent->name);
        $this->get(route('trainer.attendance.report', ['batch' => $otherBatch->id]))
            ->assertNotFound();
        $export = $this->get(route('trainer.attendance.export', ['batch' => $batch->id]))
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($student->name, $export->streamedContent());
        $this->assertStringNotContainsString($otherStudent->name, $export->streamedContent());
    }

    private function createCourse(string $name): Course
    {
        return Course::create([
            'name_bn' => $name,
            'name_en' => $name,
            'level' => 'Level 2',
            'seats_total' => 20,
            'seats_available' => 20,
            'is_active' => true,
        ]);
    }

    private function createBatch(Course $course, User $trainer): Batch
    {
        return Batch::create([
            'course_id' => $course->id,
            'trainer_id' => $trainer->id,
            'name_bn' => 'Assigned batch',
            'name_en' => 'Assigned batch',
            'seats' => 20,
            'is_active' => true,
        ]);
    }

    private function enroll(User $student, Course $course, Batch $batch, string $status): void
    {
        Application::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'application_no' => 'ATT-'.strtoupper(fake()->unique()->bothify('????####')),
            'full_name' => $student->name,
            'nid' => '123456789',
            'mobile' => '01712345678',
            'status' => $status,
        ]);
    }
}
