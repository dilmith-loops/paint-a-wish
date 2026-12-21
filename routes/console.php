<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// php artisan admin:create you@example.com "Your Name"             (asks for a password)
// php artisan admin:create you@example.com "Your Name" --generate  (makes a strong random one and shows it once)
Artisan::command('admin:create {email} {name=Admin} {--generate : Generate a strong random password}', function (string $email, string $name) {
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('That email address is not valid.');

        return 1;
    }
    $password = $this->option('generate')
        ? \Illuminate\Support\Str::password(20, symbols: false) // letters + numbers, easy to paste
        : $this->secret('Password (min 12 characters)');
    if (strlen((string) $password) < 12) {
        $this->error('Password must be at least 12 characters.');

        return 1;
    }
    \App\Models\User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => \Illuminate\Support\Facades\Hash::make($password)]);
    $this->info("Admin {$email} is ready. Log in at /admin");
    if ($this->option('generate')) {
        $this->line("Password: {$password}");
        $this->warn('Save it in a password manager now. It is not stored anywhere in plain text.');
    }
})->purpose('Create or reset an admin user for the leads panel');
