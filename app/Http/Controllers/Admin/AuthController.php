<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RecaptchaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        return view('admin.login');
    }

    public function login(Request $request, RecaptchaService $recaptcha)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $email = Str::lower($credentials['email']);
        $key = 'admin-login:'.$email.'|'.$request->ip();   // 5 tries a minute from one address
        $emailKey = 'admin-login-email:'.$email;           // 10 tries an hour for one account, from anywhere

        foreach ([[$key, 5], [$emailKey, 10]] as [$k, $max]) {
            if (RateLimiter::tooManyAttempts($k, $max)) {
                throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($k) / 60).' min.']);
            }
        }
        $recaptcha->validateOrFail($request, 'admin_login');
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($emailKey, 3600);
            throw ValidationException::withMessages(['email' => 'These details don\'t match an admin account.']);
        }
        RateLimiter::clear($key);
        RateLimiter::clear($emailKey);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
