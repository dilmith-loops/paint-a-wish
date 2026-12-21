@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<div class="top"><div><div class="bar"></div><h1>Dashboard</h1><p>Christmas 2026 · Paint a Wish campaign · updated {{ now()->format('d M, H:i') }}</p></div>
  <a class="btn red" href="{{ route('admin.leads.export') }}">@include('admin.icon', ['i' => 'download']) Export all leads (CSV)</a></div>

<div class="grid g4 mb">
  <div class="card kpi hl"><div class="l">@include('admin.icon', ['i' => 'leads']) Leads</div><div class="n">{{ number_format($stats['leads']) }}</div><div class="s">{{ $stats['leadsToday'] }} today · {{ $stats['leadsNew'] }} waiting for a call</div></div>
  <div class="card kpi"><div class="l">@include('admin.icon', ['i' => 'check']) Converted leads</div><div class="n">{{ number_format($stats['converted']) }}</div><div class="s">{{ $stats['leads'] ? round($stats['converted'] / $stats['leads'] * 100) : 0 }}% of leads</div></div>
  <div class="card kpi"><div class="l">@include('admin.icon', ['i' => 'brush']) Wishes painted</div><div class="n">{{ number_format($stats['wishes']) }}</div><div class="s">{{ $stats['wishesToday'] }} today · {{ $stats['replies'] }} {{ $stats['replies'] === 1 ? 'reply' : 'replies' }}<br>Home page shows {{ number_format(\App\Models\Setting::publicWishCount()) }} · <a href="{{ route('admin.settings') }}">Edit</a></div></div>
  <div class="card kpi"><div class="l">@include('admin.icon', ['i' => 'gift']) Wish links opened</div><div class="n">{{ number_format($stats['opens']) }}</div><div class="s">{{ $stats['wishes'] ? number_format($stats['opens'] / $stats['wishes'], 1) : '0' }} opens per wish</div></div>
</div>

@php
  $peak = max($chart->max('wishes'), $chart->max('leads'));
  // a round number for the top of the scale (4, 5, 10, 20, 50, 100…)
  $top = $peak <= 4 ? 4 : (function ($n) { $p = 10 ** floor(log10($n)); foreach ([1, 2, 5, 10] as $m) { if ($n <= $m * $p) return $m * $p; } })($peak);
  $sumW = $chart->sum('wishes'); $sumL = $chart->sum('leads'); $todayStr = now()->toDateString();
  $shadeMax = max(1, $shades->max('c'));
@endphp
<div class="grid g2 mb">
  <div class="card">
    <div class="card-h"><h2>Last 14 days</h2>
      <div class="legend"><span><i style="background:#2F805B"></i>Wishes <b>{{ $sumW }}</b></span><span><i style="background:#C8102E"></i>Leads <b>{{ $sumL }}</b></span></div></div>
    <div class="chart">
      <div class="yaxis"><span>{{ $top }}</span><span>{{ $top / 2 == (int) ($top / 2) ? $top / 2 : '' }}</span><span>0</span></div>
      <div class="plot">
        @foreach($chart as $day)
          @php($d = \Illuminate\Support\Carbon::parse($day['date']))
          <div class="col {{ $day['date'] === $todayStr ? 'today' : '' }}" title="{{ $d->format('D d M') }}: {{ $day['wishes'] }} wishes, {{ $day['leads'] }} leads">
            <div class="bars">
              <div class="b bw" style="height:{{ $day['wishes'] / $top * 100 }}%">@if($day['wishes'])<span>{{ $day['wishes'] }}</span>@endif</div>
              <div class="b bl" style="height:{{ $day['leads'] / $top * 100 }}%">@if($day['leads'])<span>{{ $day['leads'] }}</span>@endif</div>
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
  <div class="card-h pad"><h2>Latest leads</h2><a class="btn ghost sm" href="{{ route('admin.leads.index') }}">View all leads →</a></div>
  <table><thead><tr><th>Date</th><th>Name</th><th>Phone</th><th>Email</th><th>Type</th><th>Came from</th><th>Status</th><th></th></tr></thead><tbody>
  @forelse($recentLeads as $l)
    <tr><td class="nowrap muted">{{ $l->created_at->format('d M, H:i') }}</td>
      <td><a href="{{ route('admin.leads.show', $l) }}"><b>{{ $l->displayName() }}</b></a></td>
      <td class="nowrap"><a href="tel:{{ $l->phone }}">{{ $l->phone }}</a></td>
      <td>{!! $l->email ? e($l->email) : '<span class="muted">—</span>' !!}</td>
      <td>{{ $l->interestLabel() }}</td>
      <td class="muted">{{ $l->sourceLabel() }}@if($l->wish)<br><span class="sw" style="background:{{ $l->wish->shadeInfo()['hex'] }}"></span>{{ $l->wish->shadeInfo()['name'] }}@endif</td>
      <td><span class="pill st-{{ $l->status }}">{{ $l->statusLabel() }}</span></td>
      <td class="r"><a class="btn ghost sm" href="{{ route('admin.leads.show', $l) }}">Open</a></td></tr>
  @empty<tr><td colspan="8" class="empty">No leads yet. They appear here as soon as someone leaves their number in the app.</td></tr>@endforelse
  </tbody></table>
</div>
@endsection
