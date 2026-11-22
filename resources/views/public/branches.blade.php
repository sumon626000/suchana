@extends('layouts.public')
@section('title', 'ব্রাঞ্চসমূহ — সুচনা SMTTI')

@section('content')
<section class="section">
  <div class="container">
    <div class="kicker"><span class="kicker-num">০২</span> — <span data-bn="ব্রাঞ্চ" data-en="Branches">ব্রাঞ্চ</span></div>
    <h2 class="section-title" data-bn="আমাদের ব্রাঞ্চসমূহ" data-en="Our Branches">আমাদের ব্রাঞ্চসমূহ</h2>

    <div class="branch-grid mt-3">
      @foreach ($branches as $branch)
        @include('public.partials.branch-card', ['branch' => $branch, 'showEmail' => true])
      @endforeach
    </div>
  </div>
</section>
@endsection
