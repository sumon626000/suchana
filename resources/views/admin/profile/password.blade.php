@extends('layouts.admin')
@section('title', 'অ্যাকাউন্ট')
@section('subtitle', 'অ্যাডমিন ইমেইল ও পাসওয়ার্ড আপডেট করুন')

@section('content')
<div style="display:grid;gap:18px;max-width:480px">
  <form method="POST" action="{{ route('admin.profile.email') }}" class="card">
    @csrf

    <h3 style="margin:0 0 14px;font-size:16px" data-bn="ইমেইল পরিবর্তন" data-en="Change email">ইমেইল পরিবর্তন</h3>

    <div class="field">
      <label>বর্তমান ইমেইল</label>
      <input type="email" value="{{ $admin->email }}" disabled>
    </div>

    <div class="field">
      <label>নতুন ইমেইল</label>
      <input type="email" name="email" value="{{ old('email', $admin->email) }}" required autocomplete="email">
      @error('email', 'email')
        <p class="muted" style="color:#c8202f;font-size:12px;margin-top:4px">{{ $message }}</p>
      @enderror
    </div>

    <div class="field">
      <label>নিশ্চিত করতে বর্তমান পাসওয়ার্ড</label>
      <input type="password" name="current_password" required autocomplete="current-password">
      @error('current_password', 'email')
        <p class="muted" style="color:#c8202f;font-size:12px;margin-top:4px">{{ $message }}</p>
      @enderror
    </div>

    <div class="admin-actions mt-2">
      <button class="btn btn-primary" type="submit">ইমেইল সেভ করুন</button>
    </div>
  </form>

  <form method="POST" action="{{ route('admin.profile.password') }}" class="card">
    @csrf

    <h3 style="margin:0 0 14px;font-size:16px" data-bn="পাসওয়ার্ড পরিবর্তন" data-en="Change password">পাসওয়ার্ড পরিবর্তন</h3>

    <div class="field">
      <label>বর্তমান পাসওয়ার্ড</label>
      <input type="password" name="current_password" required autocomplete="current-password">
      @error('current_password', 'password')
        <p class="muted" style="color:#c8202f;font-size:12px;margin-top:4px">{{ $message }}</p>
      @enderror
    </div>

    <div class="field">
      <label>নতুন পাসওয়ার্ড</label>
      <input type="password" name="password" required minlength="6" autocomplete="new-password">
      @error('password', 'password')
        <p class="muted" style="color:#c8202f;font-size:12px;margin-top:4px">{{ $message }}</p>
      @enderror
    </div>

    <div class="field">
      <label>নতুন পাসওয়ার্ড নিশ্চিত করুন</label>
      <input type="password" name="password_confirmation" required minlength="6" autocomplete="new-password">
    </div>

    <div class="admin-actions mt-2">
      <button class="btn btn-primary" type="submit">পাসওয়ার্ড সেভ করুন</button>
    </div>
  </form>
</div>
@endsection
