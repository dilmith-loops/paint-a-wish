@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<div class="top"><div><div class="bar"></div><h1>Dashboard</h1><p>Christmas 2026 · Paint a Wish campaign · updated {{ now()->format('d M, H:i') }}</p></div>
  <a class="btn red" href="{{ route('admin.wishes.export') }}">@include('admin.icon', ['i' => 'download']) Export all wishes (CSV)</a></div>

<div class="grid g4 mb">
  <div class="card kpi hl"><div class="l">@include('admin.icon', ['i' => 'brush']) Wishes painted</div><div class="n">{{ number_format($stats['wishes']) }}</div><div class="s">{{ $stats['wishesToday'] }} today · {{ $stats['week'] }} in the last 7 days<br>Home page shows {{ number_format(\App\Models\Setting::publicWishCount()) }} · <a href="{{ route('admin.settings') }}">Edit</a></div></div>
  <div class="card kpi"><div class="l">@include('admin.icon', ['i' => 'gift']) Wish links opened</div><div class="n">{{ number_format($stats['opens']) }}</div><div class="s">{{ $stats['wishes'] ? number_format($stats['opens'] / $stats['wishes'], 1) : '0' }} opens per wish</div></div>
  <div class="card kpi"><div class="l">@include('admin.icon', ['i' => 'check']) Wishes painted back</div><div class="n">{{ number_format($stats['replies']) }}</div><div class="s">{{ $stats['wishes'] ? round($stats['replies'] / $stats['wishes'] * 100) : 0 }}% of wishes are replies</div></div>
  <div class="card kpi"><div class="l">@include('admin.icon', ['i' => 'tree']) On the Wish Tree</div><div class="n">{{ number_format($stats['onTree']) }}</div><div class="s">{{ $stats['hidden'] }} hidden · <a href="{{ route('admin.wishes.index', ['status' => 'hidden']) }}">Review</a></div></div>
</div>

@php
  $peak = $chart->max('wishes');
  // a round number for the top of the scale (4, 5, 10, 20, 50, 100…)
  $top = $peak <= 4 ? 4 : (function ($n) { $p = 10 ** floor(log10($n)); foreach ([1, 2, 5, 10] as $m) { if ($n <= $m * $p) return $m * $p; } })($peak);
  $sumW = $chart->sum('wishes'); $todayStr = now()->toDateString();
  $shadeMax = max(1, $shades->max('c'));
@endphp
<div class="grid g2 mb">
  <div class="card">
    <div class="card-h"><h2>Last 14 days</h2>
      <div class="legend"><span><i style="background:#2F805B"></i>Wishes <b>{{ $sumW }}</b></span></div></div>
    <div class="chart">
      <div class="yaxis"><span>{{ $top }}</span><span>{{ $top / 2 == (int) ($top / 2) ? $top / 2 : '' }}</span><span>0</span></div>
      <div class="plot">
        @foreach($chart as $day)
          @php($d = \Illuminate\Support\Carbon::parse($day['date']))
          <div class="col {{ $day['date'] === $todayStr ? 'today' : '' }}" title="{{ $d->format('D d M') }}: {{ $day['wishes'] }} {{ $day['wishes'] === 1 ? 'wish' : 'wishes' }}">
            <div class="bars">
              <div class="b bw" style="height:{{ $day['wishes'] / $top * 100 }}%">@if($day['wishes'])<span>{{ $day['wishes'] }}</span>@endif</div>
            </div>
            <div class="d">{{ $day['date'] === $todayStr ? 'Today' : $d->format('d') }}@if($loop->first || $d->day === 1)<small>{{ $d->format('M') }}</small>@endif</div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h2>Most-wished shades</h2><span class="muted small">{{ $stats['wishes'] }} {{ $stats['wishes'] === 1 ? 'wish' : 'wishes' }}</span></div>
    <ul class="shades">
      @foreach($shades as $s)
        <li class="{{ $s['c'] ? '' : 'zero' }}"><span class="sw" style="background:{{ $s['hex'] }}"></span>
          <span class="nm">{{ $s['name'] }} <span class="muted">{{ $s['code'] }}</span></span>
          <span class="track"><i style="width:{{ $s['c'] / $shadeMax * 100 }}%;background:{{ $s['hex'] }}"></i></span><b>{{ $s['c'] }}</b></li>
      @endforeach
    </ul>
  </div>
</div>

<div class="card tbl">
  <div class="card-h pad"><h2>Latest wishes</h2><a class="btn ghost sm" href="{{ route('admin.wishes.index') }}">View all wishes →</a></div>
  <table><thead><tr><th>Date</th><th>Shade</th><th>To / From</th><th>Message</th><th>Opens</th><th>Status</th></tr></thead><tbody>
  @forelse($recentWishes as $w)
    @php($s = $w->shadeInfo())
    <tr class="{{ $w->hidden ? 'is-hidden' : '' }}"><td class="nowrap muted">{{ $w->created_at->format('d M, H:i') }}</td>
      <td class="nowrap"><span class="sw" style="background:{{ $s['hex'] }}"></span>{{ $s['name'] }}</td>
      <td>To <b>{{ $w->to_name }}</b><br><span class="muted">from {{ $w->from_name }}</span></td>
      <td class="msg">{{ $w->message }}</td>
      <td>{{ $w->opens }}</td>
      <td>@if($w->hidden)<span class="pill st-new">Hidden</span>@elseif($w->on_tree)<span class="pill st-converted">On tree</span>@else<span class="pill st-not_interested">Private</span>@endif</td></tr>
  @empty<tr><td colspan="6" class="empty">No wishes yet. They appear here as soon as someone paints one.</td></tr>@endforelse
  </tbody></table>
</div>
@endsection
