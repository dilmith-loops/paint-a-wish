@extends('admin.layout')
@section('title', 'Wishes')
@section('content')
<div class="top"><div><div class="bar"></div><h1>Wishes</h1><p>Every wish painted. Hide a wish to remove its colour from the public tree.</p></div></div>
<form class="filters" method="get">
  <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search names or message" style="min-width:260px">
  <select name="view"><option value="">All wishes</option><option value="hidden" @selected(($filters['view'] ?? '') === 'hidden')>Hidden only</option></select>
  <button class="btn" type="submit">Filter</button>
  @if(array_filter($filters))<a class="btn ghost" href="{{ route('admin.wishes.index') }}">Clear</a>@endif
</form>
<div class="card tbl">
<table><thead><tr><th>Date</th><th>Shade</th><th>To / From</th><th>Message</th><th>Opens</th><th>Tree</th><th></th></tr></thead><tbody>
@forelse($wishes as $w)
  @php($s = $w->shadeInfo())
  <tr style="{{ $w->hidden ? 'opacity:.55' : '' }}">
    <td class="nowrap muted">{{ $w->created_at->format('d M, H:i') }}</td>
    <td class="nowrap"><span class="sw" style="background:{{ $s['hex'] }}"></span>{{ $s['name'] }}</td>
    <td class="nowrap">To <b>{{ $w->to_name }}</b><br><span class="muted">from {{ $w->from_name }}</span>@if($w->reply_to_id)<br><span class="pill st-contacted">Reply</span>@endif</td>
    <td class="msg">{{ $w->message }}</td>
    <td>{{ $w->opens }}@if($w->leads_count)<br><span class="pill st-converted">{{ $w->leads_count }} {{ $w->leads_count === 1 ? 'lead' : 'leads' }}</span>@endif</td>
    <td>@if($w->hidden)<span class="pill st-new">Hidden</span>@elseif($w->on_tree)<span class="pill st-converted">On tree</span>@else<span class="pill st-not_interested">Private</span>@endif</td>
    <td class="nowrap r"><a class="btn ghost sm" href="{{ $w->url() }}" target="_blank" rel="noopener">View</a>
      <form method="post" action="{{ route('admin.wishes.toggle', $w) }}" style="display:inline">@csrf<button class="btn ghost sm" type="submit">{{ $w->hidden ? 'Unhide' : 'Hide' }}</button></form>
      <form method="post" action="{{ route('admin.wishes.destroy', $w) }}" style="display:inline" onsubmit="return confirm('Delete this wish permanently? Any linked leads will be kept.')">@csrf @method('delete')<button class="btn ghost sm" type="submit" style="color:#a50e27;border-color:#f0c4cb">Delete</button></form></td>
  </tr>
@empty<tr><td colspan="7" class="muted">No wishes yet.</td></tr>@endforelse
</tbody></table>
@include('admin.pagination', ['p' => $wishes])
</div>
@endsection
