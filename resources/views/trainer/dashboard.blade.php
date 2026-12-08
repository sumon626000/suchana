@extends('layouts.public')
@section('title', 'প্রশিক্ষক ড্যাশবোর্ড — সূচনা SMTTI')

@section('content')
<section class="section">
  <div class="container">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
      <h1 class="section-title" style="font-size:30px;margin-bottom:4px">প্রশিক্ষক ড্যাশবোর্ড</h1>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-danger btn-sm" type="submit">লগআউট</button>
      </form>
    </div>

    <div class="card mt-3">
      <h2>আমার ব্যাচসমূহ</h2>
      @if ($batches->isNotEmpty())
        <a class="btn btn-outline btn-sm" href="{{ route('trainer.attendance.report', ['batch' => $batches->first()->id]) }}">উপস্থিতির রিপোর্ট / CSV</a>
      @endif
      @forelse ($batches as $batch)
        <div class="notice-card mt-2" style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap">
          <div>
            <strong>{{ $batch->name_bn }}</strong>
            <div class="muted">{{ $batch->course?->name_bn }} · {{ $batch->time_bn }}</div>
          </div>
          <a class="btn btn-primary btn-sm" href="{{ route('attendance.index', ['course' => $batch->course_id, 'batch' => $batch->id]) }}">উপস্থিতি নিন</a>
        </div>
      @empty
        <p class="muted">আপনার নামে কোনো সক্রিয় ব্যাচ বরাদ্দ নেই।</p>
      @endforelse
    </div>

    <div class="card mt-3">
      <h2>সাম্প্রতিক উপস্থিতি</h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>তারিখ</th><th>শিক্ষার্থী</th><th>কোর্স / ব্যাচ</th><th>অবস্থা</th></tr></thead>
          <tbody>
            @forelse ($recentAttendance as $record)
              <tr>
                <td>{{ $record->date?->format('d M Y') }}</td>
                <td>{{ $record->student?->name }}</td>
                <td>{{ $record->course?->name_bn }} / {{ $record->batch?->name_bn }}</td>
                <td>{{ ucfirst($record->status) }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="empty">এখনো কোনো উপস্থিতি রেকর্ড নেই।</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
@endsection
