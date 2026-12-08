@extends('layouts.public')
@section('title', 'ভর্তি আবেদন — সুচনা SMTTI')

@section('content')
<section class="section">
  <div class="container">
    <div class="form-card">
      <div class="kicker"><span class="kicker-num">আবেদন</span></div>
      <h1 class="section-title" style="font-size:30px" data-bn="ভর্তির আবেদন" data-en="Admission Application">ভর্তির আবেদন</h1>
      <p class="muted" data-bn="সব তথ্য সঠিকভাবে পূরণ করুন। জমা দেওয়ার পর একটি ইউনিক আবেদন নম্বর পাবেন।" data-en="Fill in all fields correctly. You will receive a unique application number after submission.">সব তথ্য সঠিকভাবে পূরণ করুন। জমা দেওয়ার পরে একটি ইউনিক আবেদন নম্বর পাবেন।</p>

      <form method="POST" action="{{ route('applications.store') }}" class="mt-3" enctype="multipart/form-data">
        @csrf

        <h3 class="form-step-title" style="font-size:17px;font-weight:700;margin-bottom:12px" data-bn="১. কোর্স ও ব্যাচ" data-en="1. Course & Batch">১. কোর্স ও ব্যাচ</h3>
        <div class="field">
          <label data-bn="কোর্স" data-en="Course">কোর্স <span class="req">*</span></label>
          <select name="course_id" required>
            <option value="">নির্বাচন করুন</option>
            @foreach ($courses as $course)
              <option value="{{ $course->id }}" @selected(old('course_id', $selectedCourse) == $course->id)>{{ $course->name_bn }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label data-bn="পছন্দের ব্যাচ (ঐচ্ছিক)" data-en="Preferred Batch (optional)">পছন্দের ব্যাচ (ঐচ্ছিক)</label>
          <select name="batch_id">
            <option value="">নির্বাচন করুন</option>
            @foreach ($batches as $batch)
              <option value="{{ $batch->id }}" @selected(old('batch_id') == $batch->id)>{{ $batch->course?->name_bn }} — {{ $batch->name_bn }}</option>
            @endforeach
          </select>
        </div>

        <h3 class="form-step-title" style="font-size:17px;font-weight:700;margin:18px 0 12px" data-bn="২. ব্যক্তিগত তথ্য" data-en="2. Personal Information">২. ব্যক্তিগত তথ্য</h3>
        <div class="field">
          <label data-bn="পূর্ণ নাম (NID অনুযায়ী)" data-en="Full Name (as per NID)">পূর্ণ নাম (NID অনুযায়ী) <span class="req">*</span></label>
          <input name="full_name" value="{{ old('full_name', auth()->user()->name) }}" required>
        </div>
        <div class="field">
          <label data-bn="জাতীয় পরিচয়পত্র (NID) নম্বর" data-en="NID Number">জাতীয় পরিচয়পত্র (NID) নম্বর <span class="req">*</span></label>
          <input name="nid" value="{{ old('nid') }}">
        </div>
        <div class="form-grid two">
          <div class="field"><label>Applicant name in Bangla <span class="req">*</span></label><input name="full_name_bn" value="{{ old('full_name_bn') }}" required></div>
          <div class="field"><label>Applicant name in English (capital letters) <span class="req">*</span></label><input name="full_name_en" value="{{ old('full_name_en') }}" required style="text-transform:uppercase"></div>
          <div class="field"><label>Father's name in Bangla <span class="req">*</span></label><input name="father_name_bn" value="{{ old('father_name_bn') }}" required></div>
          <div class="field"><label>Father's name in English <span class="req">*</span></label><input name="father_name_en" value="{{ old('father_name_en') }}" required style="text-transform:uppercase"></div>
          <div class="field"><label>Mother's name in Bangla <span class="req">*</span></label><input name="mother_name_bn" value="{{ old('mother_name_bn') }}" required></div>
          <div class="field"><label>Mother's name in English <span class="req">*</span></label><input name="mother_name_en" value="{{ old('mother_name_en') }}" required style="text-transform:uppercase"></div>
          <div class="field"><label>Birth registration number</label><input name="birth_registration" value="{{ old('birth_registration') }}"></div>
          <div class="field"><label>Date of birth <span class="req">*</span></label><input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" required max="{{ now()->subDay()->toDateString() }}"></div>
          <div class="field"><label>Blood group</label><select name="blood_group"><option value="">Select</option>@foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group)<option value="{{ $group }}" @selected(old('blood_group') === $group)>{{ $group }}</option>@endforeach</select></div>
          <div class="field"><label>Gender <span class="req">*</span></label><select name="gender" required><option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="third_gender">Third gender</option></select></div>
          <div class="field"><label>Disability <span class="req">*</span></label><select name="has_disability" required><option value="">Select</option><option value="1">Yes</option><option value="0">No</option></select></div>
          <div class="field"><label>Nationality <span class="req">*</span></label><input name="nationality" value="{{ old('nationality', 'Bangladeshi') }}" required></div>
          <div class="field"><label>Religion <span class="req">*</span></label><input name="religion" value="{{ old('religion') }}" required></div>
          <div class="field"><label>Last education <span class="req">*</span></label><input name="last_education" value="{{ old('last_education') }}" required></div>
          <div class="field"><label>Passing year <span class="req">*</span></label><input name="passing_year" type="number" min="1950" max="{{ now()->year }}" value="{{ old('passing_year') }}" required></div>
          <div class="field"><label>Education session <span class="req">*</span></label><input name="education_session" value="{{ old('education_session') }}" required></div>
        </div>
        <div class="field">
          <label data-bn="মোবাইল নম্বর" data-en="Mobile Number">মোবাইল নম্বর <span class="req">*</span></label>
          <input name="mobile" value="{{ old('mobile', auth()->user()->mobile) }}" required inputmode="numeric" placeholder="01XXXXXXXXX">
        </div>
        <div class="field">
          <label data-bn="জিমেইল" data-en="Gmail">জিমেইল <span class="req">*</span></label>
          <input name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required>
        </div>

        <h3 class="form-step-title" style="font-size:17px;font-weight:700;margin:18px 0 12px" data-bn="৩. ঠিকানা" data-en="3. Address">৩. ঠিকানা</h3>
        <div class="field">
          <label data-bn="জেলা" data-en="District">জেলা <span class="req">*</span></label>
          <select name="district" required>
            <option value="">নির্বাচন করুন</option>
            @foreach ($districts as $d)
              <option value="{{ $d->name_bn }}" @selected(old('district') === $d->name_bn)>{{ $d->name_bn }} ({{ $d->name_en }})</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label data-bn="উপজেলা / থানা" data-en="Upazila / Thana">উপজেলা / থানা <span class="req">*</span></label>
          <select name="thana" id="thanaSelect" data-old="{{ old('thana') }}" required>
            <option value="">প্রথমে জেলা নির্বাচন করুন</option>
          </select>
        </div>

        <h3 class="form-step-title" style="font-size:17px;font-weight:700;margin:18px 0 12px" data-bn="৪. ব্যাংক তথ্য" data-en="4. Bank Information">৪. ব্যাংক তথ্য</h3>
        <div class="field">
          <label data-bn="ব্যাংকের নাম" data-en="Bank Name">ব্যাংকের নাম <span class="req">*</span></label>
          <input name="bank_name" value="{{ old('bank_name') }}" required>
        </div>
        <div class="field">
          <label data-bn="অ্যাকাউন্ট নম্বর" data-en="Account Number">অ্যাকাউন্ট নম্বর <span class="req">*</span></label>
          <input name="bank_account" value="{{ old('bank_account') }}" required>
        </div>
        <div class="field">
          <label data-bn="শাখা" data-en="Branch">শাখা <span class="req">*</span></label>
          <input name="bank_branch" value="{{ old('bank_branch') }}" required>
        </div>

        <h3>Present address</h3>
        <div class="form-grid two">
          <div class="field"><label>Village <span class="req">*</span></label><input name="present_village" value="{{ old('present_village') }}" required></div>
          <div class="field"><label>Post office <span class="req">*</span></label><input name="present_post_office" value="{{ old('present_post_office') }}" required></div>
          <div class="field"><label>Upazila <span class="req">*</span></label><input name="present_upazila" value="{{ old('present_upazila') }}" required></div>
          <div class="field"><label>District <span class="req">*</span></label><input name="present_district" value="{{ old('present_district') }}" required></div>
        </div>
        <h3>Permanent address</h3>
        <div class="form-grid two">
          <div class="field"><label>Village <span class="req">*</span></label><input name="permanent_village" value="{{ old('permanent_village') }}" required></div>
          <div class="field"><label>Post office <span class="req">*</span></label><input name="permanent_post_office" value="{{ old('permanent_post_office') }}" required></div>
          <div class="field"><label>Upazila <span class="req">*</span></label><input name="permanent_upazila" value="{{ old('permanent_upazila') }}" required></div>
          <div class="field"><label>District <span class="req">*</span></label><input name="permanent_district" value="{{ old('permanent_district') }}" required></div>
        </div>
        <h3>Required documents</h3>
        <div class="field"><label>Passport photo (exactly 300 × 300 px) <span class="req">*</span></label><input type="file" name="passport_photo" accept="image/jpeg,image/png" required><small>JPG/PNG, max 5 MB</small></div>
        <div class="field"><label>Signature (exactly 100 × 80 px) <span class="req">*</span></label><input type="file" name="signature_image" accept="image/jpeg,image/png" required><small>JPG/PNG, max 2 MB</small></div>
        <div class="field"><label>NID scan</label><input type="file" name="nid_document" accept="image/jpeg,image/png,application/pdf"><small>JPG/PNG/PDF, max 5 MB. Upload this or the birth registration scan.</small></div>
        <div class="field"><label>Birth registration scan</label><input type="file" name="birth_registration_document" accept="image/jpeg,image/png,application/pdf"><small>JPG/PNG/PDF, max 5 MB. Upload this or the NID scan.</small></div>
        <div class="field" style="display:flex;gap:10px;align-items:flex-start;margin-top:8px">
          <input type="checkbox" name="consent" value="1" id="consent" style="width:18px;height:18px;margin-top:4px" @checked(old('consent')) required>
          <label for="consent" style="margin:0;font-weight:500" data-bn="আমি নিশ্চিত করছি যে উপরের সব তথ্য সত্য এবং শর্তাবলীতে সম্মত আছি।" data-en="I confirm all information above is true and I agree to the terms.">আমি নিশ্চিত করছি যে উপরের সব তথ্য সত্য এবং শর্তাবলীতে সম্মত আছি।</label>
        </div>

        <div class="form-actions">
          <button class="btn btn-primary btn-lg" type="submit" data-bn="আবেদন জমা দিন" data-en="Submit Application">আবেদন জমা দিন</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var map = @json($thanasByDistrict);
  var dSel = document.querySelector('select[name="district"]');
  var tSel = document.getElementById('thanaSelect');
  if (!dSel || !tSel) return;

  function rebuild(preserve) {
    var list = map[dSel.value] || [];
    tSel.innerHTML = '<option value="">নির্বাচন করুন</option>' + list.map(function (n) {
      return '<option value="' + n + '">' + n + '</option>';
    }).join('');
    if (preserve) tSel.value = preserve;
  }

  dSel.addEventListener('change', function () { rebuild(''); });
  rebuild(tSel.getAttribute('data-old') || '');
})();
</script>
@endpush
