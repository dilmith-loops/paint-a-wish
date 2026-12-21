@extends('admin.layout')
@section('title', $lead->displayName())
@section('content')
<div class="top"><div><a href="{{ route('admin.leads.index') }}">← All leads</a><h1 style="margin-top:6px">{{ $lead->displayName() }}</h1>
  <p>Lead #{{ $lead->id }} · {{ $lead->created_at->format('d M Y, H:i') }} · <span class="pill st-{{ $lead->status }}">{{ $lead->statusLabel() }}</span></p></div>
  <div style="display:flex;gap:8px"><a class="btn" href="tel:{{ $lead->phone }}">@include('admin.icon', ['i' => 'phone']) Call</a><a class="btn" style="background:#25D366" href="https://wa.me/{{ ltrim($lead->phone, '+') }}" target="_blank" rel="noopener">WhatsApp</a></div></div>

<div class="grid g2">
  <div class="card"><h2>Details</h2>
    <dl>
      <dt>Phone</dt><dd>{{ $lead->phone }}</dd>
      <dt>Email</dt><dd>{{ $lead->email ?: '—' }}</dd>
      <dt>City</dt><dd>{{ $lead->city ?: '—' }}</dd>
      <dt>Type</dt><dd>{{ $lead->interestLabel() }}</dd>
      <dt>Details given at</dt><dd>{{ $lead->sourceLabel() }}</dd>
      <dt>Campaign</dt><dd>{{ collect([$lead->utm_source, $lead->utm_medium, $lead->utm_campaign])->filter()->join(' / ') ?: '—' }}</dd>
      <dt>Consent</dt><dd>{{ $lead->consented_at?->format('d M Y, H:i') }}<br><span class="muted">“{{ $lead->consent_text }}”</span></dd>
      @if($lead->wish)
        <dt>Their wish</dt><dd><span class="sw" style="background:{{ $lead->wish->shadeInfo()['hex'] }}"></span>{{ $lead->wish->shadeInfo()['name'] }} ({{ $lead->wish->shadeInfo()['code'] }})<br>
          <span class="muted">To {{ $lead->wish->to_name }} from {{ $lead->wish->from_name }}</span><div class="msg">{{ $lead->wish->message }}</div>
          <a href="{{ $lead->wish->url() }}" target="_blank" rel="noopener">Open wish ↗</a></dd>
      @endif
    </dl>
  </div>
  <div class="card"><h2>Follow-up</h2>
    <form method="post" action="{{ route('admin.leads.update', $lead) }}">@csrf @method('put')
      <label class="muted" style="font-weight:700">Status</label><br>
      <select name="status" style="width:100%;margin:4px 0 12px">
        @foreach(config('wishes.lead_statuses') as $k => $v)<option value="{{ $k }}" @selected($lead->status === $k)>{{ $v }}</option>@endforeach</select>
      <label class="muted" style="font-weight:700">Notes</label>
      <textarea name="notes" rows="7" style="width:100%;margin-top:4px" placeholder="Call notes, visit date, quote…">{{ old('notes', $lead->notes) }}</textarea>
      @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
      <p><button class="btn red" type="submit">Save</button></p>
    </form>
    <form method="post" action="{{ route('admin.leads.destroy', $lead) }}" onsubmit="return confirm('Delete this lead permanently? Use this for data-removal requests.')">@csrf @method('delete')
      <button class="btn ghost sm" type="submit">Delete lead</button></form>
  </div>
</div>
@endsection
