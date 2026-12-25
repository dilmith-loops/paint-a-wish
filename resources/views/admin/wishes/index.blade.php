@extends('admin.layout')
@section('title', 'Wishes')
@section('content')
<div class="top"><div><div class="bar"></div><h1>Wishes</h1><p>Every wish painted. Hide a wish to take it off the tree and stop its link from opening.</p></div>
  <a class="btn red" href="{{ route('admin.wishes.export', $filters) }}">@include('admin.icon', ['i' => 'download']) Export CSV{{ $filters ? ' (filtered)' : '' }}</a></div>

<form class="filters" method="get">
  <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search names, message or wish code" style="min-width:260px">
  <select name="status"><option value="">All statuses</option>
    @foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach</select>
  <select name="type"><option value="">All types</option>
    @foreach($types as $k => $v)<option value="{{ $k }}" @selected(($filters['type'] ?? '') === $k)>{{ $v }}</option>@endforeach</select>
  <label class="dt"><span>From</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
  <label class="dt"><span>To</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
  <button class="btn" type="submit">Filter</button>
  @if($filters)<a class="btn ghost" href="{{ route('admin.wishes.index') }}">Clear</a>@endif
</form>

<div class="card tbl">
<table><thead><tr><th>Date</th><th>Shade</th><th>To / From</th><th>Message</th><th>Opens</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($wishes as $w)
  @php($s = $w->shadeInfo())
  <tr class="{{ $w->hidden ? 'is-hidden' : '' }}">
    <td class="nowrap muted">{{ $w->created_at->format('d M Y, H:i') }}</td>
    <td class="nowrap"><span class="sw" style="background:{{ $s['hex'] }}"></span>{{ $s['name'] }} <span class="muted">{{ $s['code'] }}</span></td>
    <td>To <b>{{ $w->to_name }}</b><br><span class="muted">from {{ $w->from_name }}</span>@if($w->reply_to_id)<br><span class="pill st-contacted">Reply</span>@endif</td>
    <td class="msg">{{ $w->message }}</td>
    <td>{{ $w->opens }}</td>
    <td>@if($w->hidden)<span class="pill st-new">Hidden</span>@elseif($w->on_tree)<span class="pill st-converted">On tree</span>@else<span class="pill st-not_interested">Private</span>@endif</td>
    <td class="nowrap r">
      @unless($w->hidden)<a class="btn ghost sm" href="{{ $w->url() }}" target="_blank" rel="noopener">View</a>@endunless
      <form method="post" action="{{ route('admin.wishes.toggle', $w) }}" class="inline">@csrf<button class="btn ghost sm" type="submit">{{ $w->hidden ? 'Unhide' : 'Hide' }}</button></form>
      <form method="post" action="{{ route('admin.wishes.destroy', $w) }}" class="inline" onsubmit="return confirm('Delete this wish permanently?')">@csrf @method('delete')<button class="btn ghost sm danger" type="submit">Delete</button></form></td>
  </tr>
@empty<tr><td colspan="7" class="empty">{{ $filters ? 'No wishes match these filters.' : 'No wishes yet.' }}</td></tr>@endforelse
</tbody></table>
@include('admin.pagination', ['p' => $wishes])
</div>
@endsection
