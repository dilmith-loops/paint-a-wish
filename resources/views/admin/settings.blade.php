@extends('admin.layout')
@section('title', 'Settings')
@section('content')
<div class="top"><div><div class="bar"></div><h1>Settings</h1><p>Change what the public app shows, without a redeploy.</p></div></div>

<div class="card set-card">
  <h2>Wish counter on the home page</h2>
  <p class="muted">This is the number in “<b>{{ number_format($shown) }}</b> wishes painted across Sri Lanka”. Every new wish adds 1 to whatever you set here.</p>

  <div class="counter-preview"><b>{{ number_format($shown) }}</b> {{ $shown === 1 ? 'wish' : 'wishes' }} painted across Sri Lanka</div>

  <form method="post" action="{{ route('admin.settings') }}">@csrf @method('put')
    <label for="wish_count">Number to show now</label>
    <div class="set-row">
      <input id="wish_count" name="wish_count" type="number" min="0" step="1" inputmode="numeric" required value="{{ old('wish_count', $shown) }}">
      <button class="btn red" type="submit">Save</button>
    </div>
    @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
  </form>

  <dl class="set-facts">
    <dt>Wishes actually painted</dt><dd>{{ number_format($real) }}</dd>
    <dt>Added on top</dt><dd>{{ $offset > 0 ? '+' : '' }}{{ number_format($offset) }}</dd>
  </dl>
  @if($offset !== 0)
    <form method="post" action="{{ route('admin.settings') }}">@csrf @method('put')
      <input type="hidden" name="wish_count" value="{{ $real }}">
      <button class="btn ghost sm" type="submit">Show the real number ({{ number_format($real) }})</button>
    </form>
  @endif
  <p class="muted small">When the number is 0 the home page says “Be the first to paint a wish this Christmas”.</p>
</div>
@endsection
