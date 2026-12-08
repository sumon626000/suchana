<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\TransactionalMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $q = $request->string('q')->toString();

        $applications = Application::with(['user', 'course', 'batch'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($qq) use ($q) {
                $qq->where('application_no', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            }))
            ->latest()
            ->get();

        return view('admin.applications.index', compact('applications', 'status', 'q'));
    }

    public function show(Application $application): View
    {
        $application->load(['user', 'course', 'batch', 'reviewer']);

        return view('admin.applications.show', compact('application'));
    }

    public function downloadDocument(Application $application, string $document): StreamedResponse
    {
        $path = $application->document_paths[$document] ?? null;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function export(Request $request): StreamedResponse
    {
        $status = $request->string('status')->toString();

        $applications = Application::with('course')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        $filename = 'applications-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($applications) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Application No', 'Name', 'Mobile', 'Email', 'District', 'Thana', 'Course', 'Status', 'Applied At']);

            foreach ($applications as $a) {
                fputcsv($out, [
                    $a->application_no,
                    $a->full_name,
                    $a->mobile,
                    $a->email,
                    $a->district,
                    $a->thana,
                    $a->course?->name_bn,
                    $a->status,
                    $a->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function updateStatus(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,verified,approved,cancelled,waitlist'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        [$old, $application] = DB::transaction(function () use ($application, $data, $request): array {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            $course = $application->course()->lockForUpdate()->firstOrFail();
            $old = $application->status;

            if ($old !== 'approved' && $data['status'] === 'approved') {
                if ($course->seats_available < 1) {
                    throw ValidationException::withMessages([
                        'status' => 'কোর্সে কোনো আসন খালি নেই।',
                    ]);
                }

                $course->decrement('seats_available');
            } elseif ($old === 'approved' && $data['status'] !== 'approved') {
                $course->increment('seats_available');
            }

            $application->status = $data['status'];
            $application->rejection_reason = $data['status'] === 'cancelled' ? ($data['rejection_reason'] ?? null) : null;
            $application->reviewed_by = $request->user()->id;
            $application->reviewed_at = now();
            $application->save();

            return [$old, $application];
        });

        if ($old !== $data['status']) {
            app(TransactionalMailer::class)->applicationStatusChanged($application->fresh(['course']));
        }

        return back()->with('success', 'আবেদনের স্ট্যাটাস আপডেট হয়েছে। ইমেইল পাঠানো হয়েছে।');
    }
}
