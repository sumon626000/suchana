<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Batch;
use App\Models\Course;
use App\Models\District;
use App\Models\Thana;
use App\Models\User;
use App\Services\TransactionalMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function create(Request $request): View
    {
        $courses = Course::where('is_active', true)->orderBy('sort_order')->get();
        $districts = District::orderBy('name_en')->get();
        $selectedCourse = Course::query()
            ->whereKey($request->integer('course'))
            ->where('is_active', true)
            ->value('id');

        $thanasByDistrict = Thana::query()
            ->with('district')
            ->whereHas('district')
            ->get()
            ->groupBy(fn (Thana $thana) => $thana->district?->name_bn ?? '')
            ->reject(fn ($group, $districtName) => $districtName === '')
            ->map(fn ($group) => $group->pluck('name_bn')->filter()->values())
            ->toArray();

        $batches = Batch::query()
            ->with('course')
            ->where('is_active', true)
            ->whereHas('course', fn ($query) => $query->where('is_active', true))
            ->orderBy('name_bn')
            ->get();

        return view('student.apply', compact('courses', 'districts', 'selectedCourse', 'thanasByDistrict', 'batches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', Rule::exists('courses', 'id')->where('is_active', true)],
            'batch_id' => [
                'nullable',
                Rule::exists('batches', 'id')->where('is_active', true)->where('course_id', $request->input('course_id')),
            ],
            'full_name' => ['required', 'string', 'max:120'],
            'full_name_bn' => ['required', 'string', 'max:120'],
            'full_name_en' => ['required', 'string', 'max:120'],
            'father_name_bn' => ['required', 'string', 'max:120'],
            'father_name_en' => ['required', 'string', 'max:120'],
            'mother_name_bn' => ['required', 'string', 'max:120'],
            'mother_name_en' => ['required', 'string', 'max:120'],
            'nid' => ['nullable', 'required_without:birth_registration', 'string', 'max:30'],
            'birth_registration' => ['nullable', 'required_without:nid', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'gender' => ['required', Rule::in(['male', 'female', 'third_gender'])],
            'has_disability' => ['required', 'boolean'],
            'nationality' => ['required', 'string', 'max:80'],
            'religion' => ['required', 'string', 'max:80'],
            'mobile' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'email' => ['required', 'email', 'max:120'],
            'district' => ['required', 'string', 'max:60'],
            'thana' => ['required', 'string', 'max:60'],
            'present_village' => ['required', 'string', 'max:120'],
            'present_post_office' => ['required', 'string', 'max:120'],
            'present_upazila' => ['required', 'string', 'max:120'],
            'present_district' => ['required', 'string', 'max:120'],
            'permanent_village' => ['required', 'string', 'max:120'],
            'permanent_post_office' => ['required', 'string', 'max:120'],
            'permanent_upazila' => ['required', 'string', 'max:120'],
            'permanent_district' => ['required', 'string', 'max:120'],
            'last_education' => ['required', 'string', 'max:120'],
            'passing_year' => ['required', 'integer', 'between:1950,'.now()->year],
            'education_session' => ['required', 'string', 'max:40'],
            'bank_name' => ['required', 'string', 'max:80'],
            'bank_account' => ['required', 'string', 'max:40'],
            'bank_branch' => ['required', 'string', 'max:80'],
            'passport_photo' => ['required', 'image', 'max:5120', 'dimensions:width=300,height=300'],
            'signature_image' => ['required', 'image', 'max:2048', 'dimensions:width=100,height=80'],
            'nid_document' => ['nullable', 'required_without:birth_registration_document', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'birth_registration_document' => ['nullable', 'required_without:nid_document', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'consent' => ['accepted'],
        ], [
            'mobile.regex' => 'সঠিক মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)।',
            'consent.accepted' => 'শর্তাবলীতে সম্মতি দিন।',
        ]);

        unset($data['consent'], $data['passport_photo'], $data['signature_image'], $data['nid_document'], $data['birth_registration_document']);

        $user = $request->user();

        $duplicate = $user->applications()
            ->where('course_id', $data['course_id'])
            ->whereIn('status', ['pending', 'verified', 'approved'])
            ->exists();

        if ($duplicate) {
            return back()->withInput()->withErrors([
                'course_id' => 'এই কোর্সে আপনার একটি সক্রিয় আবেদন ইতিমধ্যে আছে।',
            ]);
        }

        $application = DB::transaction(function () use ($user, &$data): Application {
            User::query()->lockForUpdate()->findOrFail($user->id);

            $duplicate = $user->applications()
                ->where('course_id', $data['course_id'])
                ->whereIn('status', ['pending', 'verified', 'approved', 'waitlist'])
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'course_id' => 'An active application for this course already exists.',
                ]);
            }

            $data['user_id'] = $user->id;
            $data['nid'] = $data['nid'] ?? '';
            $data['full_name'] = $data['full_name_bn'];
            $data['application_no'] = $this->generateApplicationNo();
            $data['status'] = 'pending';
            $data['consented_at'] = now();

            return Application::create($data);
        });
        $documents = [];
        foreach (['passport_photo', 'signature_image', 'nid_document', 'birth_registration_document'] as $field) {
            if ($request->hasFile($field)) {
                $documents[$field] = $request->file($field)->store('applications/'.$user->id, 'local');
            }
        }
        $application->document_paths = $documents;
        $application->save();
        $application->load('course');

        app(TransactionalMailer::class)->applicationReceived($application);

        return redirect()->route('applications.show', $application)
            ->with('success', 'আবেদন সফলভাবে জমা হয়েছে। আপনার আবেদন নম্বর: '.$application->application_no);
    }

    public function show(Request $request, Application $application): View
    {
        $user = $request->user();
        if ($application->user_id !== $user->id) {
            abort(403);
        }

        $application->load(['course', 'batch']);

        return view('student.application', compact('application'));
    }

    public function downloadDocument(Request $request, Application $application, string $document): StreamedResponse
    {
        abort_unless($application->user_id === $request->user()->id, 403);

        $path = $application->document_paths[$document] ?? null;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function trackForm(): View
    {
        return view('public.track', ['application' => null, 'searched' => false]);
    }

    public function track(Request $request): View
    {
        $data = $request->validate([
            'application_no' => ['required', 'string', 'max:40'],
            'mobile' => ['required', 'regex:/^01[3-9]\d{8}$/'],
        ]);

        $application = Application::where('application_no', trim($data['application_no']))
            ->where('mobile', $data['mobile'])
            ->with(['course', 'batch'])
            ->first();

        return view('public.track', ['application' => $application, 'searched' => true]);
    }

    private function generateApplicationNo(): string
    {
        $year = now()->format('Y');
        do {
            $no = 'SMTTI-'.$year.'-'.Str::upper(Str::random(8));
        } while (Application::where('application_no', $no)->exists());

        return $no;
    }
}
