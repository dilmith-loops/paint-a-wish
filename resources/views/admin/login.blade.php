<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin login · Paint a Wish</title>
<link rel="icon" href="{{ asset('admin-assets/icon.svg') }}">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v=5">
</head>
<body class="login">
<div class="card">
  <img class="logo" src="{{ asset('admin-assets/logo.jpg') }}" alt="asianpaints Causeway">
  <div class="bar"></div>
    <h1>Paint a Wish admin</h1>
    <p class="muted">Sign in to view wishes and leads.</p>
    <form method="post" action="{{ url('admin/login') }}">@csrf
      <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>
      <label>Password</label><input type="password" name="password" required>
      <label style="font-weight:600"><input type="checkbox" name="remember" value="1" style="width:auto"> Keep me signed in</label>
      @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
      <p><button class="btn red" type="submit" style="width:100%;justify-content:center">Sign in</button></p>
    </form>
</div>
@include('admin.password-toggle')
</body>
</html>
