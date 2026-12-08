<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRevision;
use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function trainerDashboard(Request $request): View
    {
        $batches = Batch::query()
            ->with('course')
            ->where('trainer_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name_bn')
            ->get();
        $batchIds = $batches->modelKeys();
        $recentAttendance = Attendance::query()
            ->with(['student', 'course', 'batch'])
            ->whereIn('batch_id', $batchIds)
            ->latest('date')
            ->limit(10)
            ->get();

        return view('trainer.dashboard', compact('batches', 'recentAttendance'));
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $courses = Course::query()
            ->where('is_active', true)
            ->when($user->role === 'trainer', fn ($query) => $query->whereHas('batches', fn ($batches) => $batches
                ->where('trainer_id', $user->id)->where('is_active', true)))
            ->orderBy('sort_order')
            ->get();

        $courseId = $request->integer('course') ?: $courses->first()?->id;
        if ($courseId && ! $courses->contains('id', $courseId)) {
            abort(403);
        }

        $batches = Batch::query()
            ->where('course_id', $courseId)
            ->where('is_active', true)
            ->when($user->role === 'trainer', fn ($query) => $query->where('trainer_id', $user->id))
            ->orderBy('name_bn')
            ->get();
        $batchId = $request->integer('batch') ?: $batches->first()?->id;
        if ($batchId && ! $batches->contains('id', $batchId)) {
            abort(403);
        }

        $date = $request->date('date')?->toDateString() ?? today()->toDateString();
        if ($date > today()->toDateString()) {
            abort(422, 'Attendance cannot be viewed for a future date.');
        }

        $students = collect();
        if ($courseId && ($user->role !== 'trainer' || $batchId)) {
            $students = User::query()
                ->where('role', 'student')
                ->where('is_active', true)
                ->whereHas('applications', fn ($query) => $query
                    ->where('course_id', $courseId)
                    ->where('status', 'approved')
                    ->when($batchId, fn ($batchQuery) => $batchQuery->where('batch_id', $batchId)))
                ->orderBy('name')
                ->get();
        }

        $existing = Attendance::query()
            ->where('course_id', $courseId)
            ->where('date', $date)
            ->when($batchId, fn ($query) => $query->where('batch_id', $batchId))
            ->get()
            ->keyBy('student_id');

        return view('attendance.index', compact('courses', 'courseId', 'batches', 'batchId', 'date', 'students', 'existing'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'marks' => ['required', 'array', 'min:1'],
            'marks.*' => ['required', 'in:present,absent,late'],
        ]);

        $trainer = $request->user();
        $course = Course::query()->whereKey($data['course_id'])->where('is_active', true)->firstOrFail();
        $batch = Batch::query()->whereKey($data['batch_id'])
            ->where('course_id', $course->id)->where('is_active', true)->firstOrFail();
        abort_unless($batch->trainer_id === $trainer->id, 403);

        $studentIds = array_map('intval', array_keys($data['marks']));
        $statuses = [];
        foreach ($data['marks'] as $studentId => $status) {
            $statuses[(int) $studentId] = $status;
        }
        $eligibleIds = User::query()
            ->where('role', 'student')
            ->where('is_active', true)
            ->whereIn('id', $studentIds)
            ->whereHas('applications', fn ($query) => $query
                ->where('course_id', $course->id)
                ->where('batch_id', $batch->id)
                ->where('status', 'approved'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        abort_unless(count($eligibleIds) === count(array_unique($studentIds)), 403);

        DB::transaction(function () use ($data, $studentIds, $statuses, $course, $batch, $trainer): void {
            foreach ($studentIds as $studentId) {
                User::query()->lockForUpdate()->findOrFail($studentId);
                $status = $statuses[$studentId];
                $attendance = Attendance::query()
                    ->where('student_id', $studentId)
                    ->where('course_id', $course->id)
                    ->whereDate('date', $data['date'])
                    ->lockForUpdate()
                    ->first();

                if ($attendance) {
                    abort_unless((int) $attendance->batch_id === (int) $batch->id, 403);
                    if ($attendance->status !== $status) {
                        AttendanceRevision::create([
                            'attendance_id' => $attendance->id,
                            'changed_by' => $trainer->id,
                            'old_status' => $attendance->status,
                            'new_status' => $status,
                            'old_batch_id' => $attendance->batch_id,
                            'new_batch_id' => $batch->id,
                            'reason' => 'Manual correction',
                        ]);
                    }
                    $attendance->update([
                        'status' => $status,
                        'method' => 'manual',
                        'marked_by' => $trainer->id,
                    ]);

                    continue;
                }

                Attendance::create([
                    'student_id' => $studentId,
                    'course_id' => $course->id,
                    'batch_id' => $batch->id,
                    'date' => $data['date'],
                    'status' => $status,
                    'method' => 'manual',
                    'marked_by' => $trainer->id,
                ]);
            }
        });

        return back()->with('success', 'Attendance saved for '.count($studentIds).' student(s).');
    }

    public function report(Request $request): View
    {
        [$courseId, $batchId, $from, $to] = $this->reportFilters($request);
        $user = $request->user();
        $isTrainerReport = $user->role === 'trainer';
        $courses = Course::query()
            ->when($isTrainerReport, fn ($query) => $query->whereHas('batches', fn ($batches) => $batches->where('trainer_id', $user->id)))
            ->orderBy('sort_order')->get();
        $batches = Batch::query()
            ->when($isTrainerReport, fn ($query) => $query->where('trainer_id', $user->id))
            ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
            ->orderBy('name_bn')->get();
        $records = Attendance::with(['student', 'course'])
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
            ->when($batchId, fn ($query) => $query->where('batch_id', $batchId))
            ->get();

        $summary = $records->groupBy('student_id')->map(function ($rows) {
            $student = $rows->first()->student;

            return [
                'name' => $student?->name ?? 'Unknown',
                'mobile' => $student?->mobile,
                'present' => $rows->where('status', 'present')->count(),
                'absent' => $rows->where('status', 'absent')->count(),
                'late' => $rows->where('status', 'late')->count(),
                'total' => $rows->count(),
            ];
        })->values();

        return view('attendance.report', compact('courses', 'batches', 'courseId', 'batchId', 'from', 'to', 'summary', 'isTrainerReport'));
    }

    public function export(Request $request): StreamedResponse
    {
        [$courseId, $batchId, $from, $to] = $this->reportFilters($request);
        $records = Attendance::with(['student', 'course'])
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
            ->when($batchId, fn ($query) => $query->where('batch_id', $batchId))
            ->orderBy('date')
            ->get();
        $filename = 'attendance-'.$from.'-to-'.$to.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($records): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Date', 'Student', 'Mobile', 'Course', 'Status', 'Method']);
            foreach ($records as $record) {
                fputcsv($output, [
                    $record->date?->format('Y-m-d'), $record->student?->name, $record->student?->mobile,
                    $record->course?->name_bn, $record->status, $record->method,
                ]);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function qrImage(Request $request): Response
    {
        $data = $request->validate([
            'course' => ['required', 'integer', 'exists:courses,id'],
            'batch' => ['required', 'integer', 'exists:batches,id'],
            'date' => ['nullable', 'date', 'in:'.today()->toDateString()],
        ]);
        $course = Course::query()->whereKey($data['course'])->where('is_active', true)->firstOrFail();
        $batch = Batch::query()->whereKey($data['batch'])->where('course_id', $course->id)
            ->where('is_active', true)->where('trainer_id', $request->user()->id)->firstOrFail();
        $date = today()->toDateString();
        $token = $this->makeAttendanceToken($course->id, $batch->id, $date, $request->user()->id);
        $url = route('attendance.scan', ['token' => $token]);
        $result = (new Builder)->build(data: $url, size: 380, margin: 12);

        return response($result->getString(), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store']);
    }

    public function scanForm(Request $request): View
    {
        $token = (string) $request->query('token', '');
        $session = $this->parseAttendanceToken($token);
        $course = $session ? Course::query()->whereKey($session['course_id'])->where('is_active', true)->first() : null;
        $batch = $session && $session['batch_id']
            ? Batch::query()->whereKey($session['batch_id'])->where('course_id', $session['course_id'])->where('is_active', true)->first()
            : null;
        if (! $batch) {
            $session = null;
        }
        $student = $request->user();
        $eligible = $session && $student && $student->applications()
            ->where('course_id', $session['course_id'])
            ->where('batch_id', $session['batch_id'])
            ->where('status', 'approved')
            ->exists();
        if (! $eligible) {
            $session = null;
        }
        $already = $session && $student && Attendance::query()
            ->where('student_id', $student->id)
            ->where('course_id', $session['course_id'])
            ->where('batch_id', $session['batch_id'])
            ->whereDate('date', $session['date'])
            ->exists();

        return view('attendance.scan', compact('session', 'course', 'batch', 'already'));
    }

    public function scanStore(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        $session = $this->parseAttendanceToken($data['token']);
        if (! $session) {
            return back()->with('error', 'This QR code is invalid or expired.');
        }

        $student = $request->user();
        $enrolled = $student->applications()
            ->where('course_id', $session['course_id'])
            ->where('batch_id', $session['batch_id'])
            ->where('status', 'approved')
            ->exists();
        if (! $enrolled) {
            abort(403);
        }

        $already = DB::transaction(function () use ($student, $session): bool {
            User::query()->lockForUpdate()->findOrFail($student->id);
            $existing = Attendance::query()
                ->where('student_id', $student->id)
                ->where('course_id', $session['course_id'])
                ->whereDate('date', $session['date'])
                ->lockForUpdate()
                ->first();
            if ($existing) {
                return true;
            }
            Attendance::create([
                'student_id' => $student->id,
                'course_id' => $session['course_id'],
                'batch_id' => $session['batch_id'],
                'date' => $session['date'],
                'status' => 'present',
                'method' => 'qr',
                'marked_by' => null,
                'notes' => 'QR self check-in',
            ]);

            return false;
        });

        return redirect()->route('student.dashboard')->with('success', $already
            ? 'Attendance was already recorded for today.'
            : 'Attendance recorded successfully.');
    }

    /** @return array{0: ?int, 1: ?int, 2: string, 3: string} */
    private function reportFilters(Request $request): array
    {
        $filters = $request->validate([
            'course' => ['nullable', 'integer', 'exists:courses,id'],
            'batch' => ['nullable', 'integer', 'exists:batches,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $user = $request->user();
        $batchId = isset($filters['batch']) ? (int) $filters['batch'] : null;
        $courseId = isset($filters['course']) ? (int) $filters['course'] : null;
        if ($user->role === 'trainer') {
            abort_unless($batchId, 403);
            $batch = Batch::query()->whereKey($batchId)
                ->where('trainer_id', $user->id)
                ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
                ->firstOrFail();
            $courseId = $batch->course_id;
        } elseif ($batchId) {
            $batch = Batch::query()->whereKey($batchId)->firstOrFail();
            abort_if($courseId && $courseId !== $batch->course_id, 422);
            $courseId = $batch->course_id;
        }
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        abort_if($from > $to, 422, 'The start date must be before the end date.');

        return [$courseId, $batchId, $from, $to];
    }

    private function makeAttendanceToken(int $courseId, int $batchId, string $date, int $trainerId): string
    {
        $expires = now()->addMinutes(10)->timestamp;
        $payload = $courseId.'|'.$batchId.'|'.$date.'|'.$expires.'|'.$trainerId;
        $signature = hash_hmac('sha256', $payload, (string) config('app.key'));

        return rtrim(strtr(base64_encode($payload.'|'.$signature), '+/', '-_'), '=');
    }

    /** @return array{course_id:int,batch_id:int,date:string,expires:int,trainer_id:int}|null */
    private function parseAttendanceToken(string $token): ?array
    {
        $raw = base64_decode(strtr($token, '-_', '+/'), true);
        if ($raw === false) {
            return null;
        }
        $parts = explode('|', $raw);
        if (count($parts) !== 6) {
            return null;
        }

        [$courseId, $batchId, $date, $expires, $trainerId, $signature] = $parts;
        if (! ctype_digit($courseId) || ! ctype_digit($batchId) || ! ctype_digit($expires) || ! ctype_digit($trainerId)
            || (int) $expires < now()->timestamp || $date !== today()->toDateString()) {
            return null;
        }
        $payload = $courseId.'|'.$batchId.'|'.$date.'|'.$expires.'|'.$trainerId;
        $expected = hash_hmac('sha256', $payload, (string) config('app.key'));
        if (! hash_equals($expected, $signature)) {
            return null;
        }
        $validAssignment = Batch::query()
            ->whereKey((int) $batchId)
            ->where('course_id', (int) $courseId)
            ->where('trainer_id', (int) $trainerId)
            ->where('is_active', true)
            ->whereHas('course', fn ($query) => $query->where('is_active', true))
            ->exists();
        if (! $validAssignment) {
            return null;
        }

        return [
            'course_id' => (int) $courseId,
            'batch_id' => (int) $batchId,
            'date' => $date,
            'expires' => (int) $expires,
            'trainer_id' => (int) $trainerId,
        ];
    }
}
