<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'Dashboard') · Paint a Wish Admin</title>
<link rel="icon" href="{{ asset('admin-assets/icon.svg') }}">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Caveat:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v=5">
</head>
<body>
<div class="shell">
  <aside class="side">
    <div class="logo"><img src="{{ asset('admin-assets/logo.jpg') }}" alt="asianpaints Causeway"></div>
    <div class="tag">Paint a Wish · Admin</div>
    <nav>
      <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">@include('admin.icon', ['i' => 'dashboard']) Dashboard</a>
      <a href="{{ route('admin.leads.index') }}" class="{{ request()->routeIs('admin.leads.*') ? 'on' : '' }}">@include('admin.icon', ['i' => 'leads']) Leads
        @php($newLeads = \App\Models\Lead::where('status','new')->count())
        @if($newLeads)<span class="badge">{{ $newLeads }}</span>@endif</a>
      <a href="{{ route('admin.wishes.index') }}" class="{{ request()->routeIs('admin.wishes.*') ? 'on' : '' }}">@include('admin.icon', ['i' => 'tree']) Wishes</a>
      <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings') ? 'on' : '' }}">@include('admin.icon', ['i' => 'settings']) Settings</a>
      <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'on' : '' }}">@include('admin.icon', ['i' => 'users']) Admins</a>
      <a href="{{ route('home') }}" target="_blank" rel="noopener">@include('admin.icon', ['i' => 'external']) Open the app</a>
    </nav>
    <div class="bottom">
      <div class="me"><span class="av">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->email }}</small></div></div>
      <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">@include('admin.icon', ['i' => 'logout']) Log out</button></form>
    </div>
  </aside>
  <main>
    @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @yield('content')
  </main>
</div>
@include('admin.password-toggle')
</body>
</html>
