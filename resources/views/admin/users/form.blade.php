@extends('admin.layout')
@php($new = ! $user->exists)
@php($self = ! $new && auth()->user()->is($user))
@section('title', $new ? 'Add admin' : 'Edit '.$user->name)
@section('content')
<div class="top"><div><div class="bar"></div><h1>{{ $new ? 'Add an admin' : ($self ? 'Your account' : 'Edit '.$user->name) }}</h1>
  <p>{{ $new ? 'They can log in at '.route('admin.login').' and manage every wish.' : $user->email }}</p></div>
  <a class="btn ghost" href="{{ route('admin.users.index') }}">Back to admins</a></div>

<form class="card set-card user-form" method="post" action="{{ $new ? route('admin.users.store') : route('admin.users.update', $user) }}">@csrf @unless($new) @method('put') @endunless
  <label for="name">Name</label>
  <input id="name" name="name" required maxlength="80" value="{{ old('name', $user->name) }}" autocomplete="off">
  @error('name')<div class="err">{{ $message }}</div>@enderror

  <label for="email">Email (used to log in)</label>
  <input id="email" name="email" type="email" required maxlength="190" value="{{ old('email', $user->email) }}" autocomplete="off">
  @error('email')<div class="err">{{ $message }}</div>@enderror

  @php($mode = old('password_mode', $new ? 'generate' : 'keep'))
  <fieldset class="pw-modes">
    <legend>Password</legend>
    @unless($new)<label class="opt"><input type="radio" name="password_mode" value="keep" @checked($mode === 'keep')> Keep the current password</label>@endunless
    <label class="opt"><input type="radio" name="password_mode" value="generate" @checked($mode === 'generate')> Generate a strong password <span class="muted">(shown once after saving)</span></label>
    <label class="opt"><input type="radio" name="password_mode" value="type" @checked($mode === 'type')> Type a password</label>
    <div class="pw-typed" @if($mode !== 'type') hidden @endif>
      <input name="password" type="password" placeholder="New password" autocomplete="new-password">
      <input name="password_confirmation" type="password" placeholder="Type it again" autocomplete="new-password">
      <p class="muted small">At least 12 characters, with letters and numbers.</p>
    </div>
    @error('password')<div class="err">{{ $message }}</div>@enderror
    @if($self)
      <div class="pw-current" @if($mode === 'keep') hidden @endif>
        <label for="current_password">Your current password</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password">
        @error('current_password')<div class="err">{{ $message }}</div>@enderror
      </div>
    @endif
  </fieldset>
  @if(! $new && ! $self)<p class="muted small">Changing the password signs {{ $user->name }} out on every device.</p>@endif

  <div class="set-row"><button class="btn red" type="submit">{{ $new ? 'Add admin' : 'Save' }}</button></div>
</form>
<script>
document.querySelectorAll('input[name=password_mode]').forEach(r => r.addEventListener('change', () => {
  const m = document.querySelector('input[name=password_mode]:checked').value;
  document.querySelector('.pw-typed').hidden = m !== 'type';
  const c = document.querySelector('.pw-current'); if (c) c.hidden = m === 'keep';
}));
</script>
@endsection
