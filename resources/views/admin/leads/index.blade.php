@extends('admin.layout')
@section('title', 'Leads')
@section('content')
<div class="top"><div><div class="bar"></div><h1>Leads</h1><p>Everyone who left their number: wish painters, site-visit and quotation requests.</p></div>
  <a class="btn red" href="{{ route('admin.leads.export', $filters) }}">@include('admin.icon', ['i' => 'download']) Export CSV{{ array_filter($filters) ? ' (filtered)' : '' }}</a></div>

<form class="filters" method="get">
  <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, phone, email, city" style="min-width:260px">
  <select name="status"><option value="">All statuses</option>
    @foreach(config('wishes.lead_statuses') as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach</select>
  <select name="interest"><option value="">All types</option>
    @foreach(config('wishes.lead_interests') as $k => $v)<option value="{{ $k }}" @selected(($filters['interest'] ?? '') === $k)>{{ $v }}</option>@endforeach</select>
  <label class="dt"><span>From</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
  <label class="dt"><span>To</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
  <button class="btn" type="submit">Filter</button>
  @if(array_filter($filters))<a class="btn ghost" href="{{ route('admin.leads.index') }}">Clear</a>@endif
</form>

<div class="card tbl">
<table><thead><tr><th>Date</th><th>Name</th><th>Phone</th><th>Email</th><th>City</th><th>Type</th><th>Came from</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($leads as $l)
  <tr>
    <td class="nowrap muted">{{ $l->created_at->format('d M Y, H:i') }}</td>
    <td><a href="{{ route('admin.leads.show', $l) }}"><b>{{ $l->displayName() }}</b></a></td>
    <td class="nowrap"><a href="tel:{{ $l->phone }}">{{ $l->phone }}</a> · <a href="https://wa.me/{{ ltrim($l->phone, '+') }}" target="_blank" rel="noopener">WhatsApp</a></td>
    <td>{!! $l->email ? e($l->email) : '<span class="muted">—</span>' !!}</td><td>{!! $l->city ? e($l->city) : '<span class="muted">—</span>' !!}</td><td>{{ $l->interestLabel() }}</td>
    <td class="muted">{{ $l->sourceLabel() }}@if($l->wish)<br><span class="sw" style="background:{{ $l->wish->shadeInfo()['hex'] }}"></span>{{ $l->wish->shadeInfo()['name'] }}@endif</td>
    <td><span class="pill st-{{ $l->status }}">{{ $l->statusLabel() }}</span></td>
    <td class="r"><a class="btn ghost sm" href="{{ route('admin.leads.show', $l) }}">Open</a></td>
  </tr>
@empty<tr><td colspan="9" class="empty">No leads match these filters.</td></tr>@endforelse
</tbody></table>
@include('admin.pagination', ['p' => $leads])
</div>
@endsection
