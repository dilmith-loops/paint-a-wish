<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin login · Paint a Wish</title>
<link rel="icon" href="{{ asset('admin-assets/icon.svg') }}">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
@php($recaptcha = app(\App\Services\RecaptchaService::class))
<link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v=5">
@if($recaptcha->enabled())
<script src="https://www.google.com/recaptcha/api.js?render={{ $recaptcha->siteKey() }}"></script>
@endif
</head>
<body class="login">
<div class="card">
  <img class="logo" src="{{ asset('admin-assets/logo.jpg') }}" alt="asianpaints Causeway">
  <div class="bar"></div>
    <h1>Paint a Wish admin</h1>
    <p class="muted">Sign in to view wishes and leads.</p>
    <form id="loginForm" method="post" action="{{ url('admin/login') }}">@csrf
      @if($recaptcha->enabled())<input type="hidden" name="recaptcha_token" id="recaptcha_token">@endif
      <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>
      <label>Password</label><input type="password" name="password" required>
      <label style="font-weight:600"><input type="checkbox" name="remember" value="1" style="width:auto"> Keep me signed in</label>
      @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
      <p><button class="btn red" type="submit" style="width:100%;justify-content:center">Sign in</button></p>
    </form>
</div>
@include('admin.password-toggle')
@if($recaptcha->enabled())
<script>
(() => {
  const form = document.getElementById('loginForm');
  const tokenInput = document.getElementById('recaptcha_token');
  let submitting = false;
  form.addEventListener('submit', (e) => {
    if (submitting || !window.grecaptcha) return;
    e.preventDefault();
    grecaptcha.ready(() => {
      grecaptcha.execute(@json($recaptcha->siteKey()), { action: 'admin_login' })
        .then((token) => { tokenInput.value = token; submitting = true; form.submit(); })
        .catch(() => { submitting = true; form.submit(); });
    });
  });
})();
</script>
@endif
</body>
</html>
