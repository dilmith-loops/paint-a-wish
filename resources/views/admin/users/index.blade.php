@extends('admin.layout')
@section('title', 'Admins')
@section('content')
<div class="top"><div><div class="bar"></div><h1>Admins</h1><p>People who can log in to this admin panel and manage the wishes.</p></div>
  <a class="btn red" href="{{ route('admin.users.create') }}">@include('admin.icon', ['i' => 'plus']) Add admin</a></div>

@if($np = session('new_password'))
  <div class="card pw-once">
    <h2>New password for {{ $np['who'] }}</h2>
    <p class="muted">Copy it now and send it to them privately. It won't be shown again.</p>
    <div class="pw-row"><code id="newPw">{{ $np['password'] }}</code>
      <button class="btn ghost sm" type="button" onclick="navigator.clipboard.writeText(document.getElementById('newPw').textContent).then(()=>{this.textContent='Copied ✓'})">Copy</button></div>
  </div>
@endif
@foreach($errors->all() as $e)<div class="flash bad">{{ $e }}</div>@endforeach

<div class="card tbl">
<table><thead><tr><th>Name</th><th>Email</th><th>Added</th><th>Last active</th><th></th></tr></thead><tbody>
@foreach($users as $u)
  <tr>
    <td><span class="avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->name, 0, 1)) }}</span><b>{{ $u->name }}</b>@if($me->is($u)) <span class="pill you">You</span>@endif</td>
    <td>{{ $u->email }}</td>
    <td class="nowrap muted">{{ $u->created_at?->format('d M Y') ?? '—' }}</td>
    <td class="nowrap muted">@if(isset($lastActive[$u->id])){{ \Illuminate\Support\Carbon::createFromTimestamp($lastActive[$u->id])->diffForHumans() }}@else Not signed in @endif</td>
    <td class="r nowrap">
      <a class="btn ghost sm" href="{{ route('admin.users.edit', $u) }}">{{ $me->is($u) ? 'Edit / change password' : 'Edit' }}</a>
      @unless($me->is($u) || $users->count() <= 1)
        <form class="inline" method="post" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Remove {{ e(addslashes($u->name)) }}? They will be signed out and can no longer log in.')">@csrf @method('delete')
          <button class="btn ghost sm danger" type="submit">Remove</button></form>
      @endunless
    </td>
  </tr>
@endforeach
</tbody></table>
</div>
<p class="muted small">Removing an admin or resetting their password signs them out on every device straight away.</p>
@endsection
