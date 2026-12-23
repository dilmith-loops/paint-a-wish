<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecaptchaService
{
    public function siteKey(): string
    {
        return trim((string) config('services.recaptcha.site_key', ''));
    }

    public function secretKey(): string
    {
        return trim((string) config('services.recaptcha.secret_key', ''));
    }

    public function minScore(): float
    {
        return (float) config('services.recaptcha.min_score', 0.5);
    }

    public function enabled(): bool
    {
        return $this->siteKey() !== '' && $this->secretKey() !== '';
    }

    public function verify(?string $token, string $expectedAction, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        $token = trim((string) $token);
        if ($token === '') {
            return false;
        }

        try {
            $payload = [
                'secret' => $this->secretKey(),
                'response' => $token,
            ];
            if ($ip) {
                $payload['remoteip'] = $ip;
            }

            $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', $payload);
            if (! $response->ok()) {
                Log::warning('reCAPTCHA verification HTTP error', ['status' => $response->status()]);

                return false;
            }

            $result = $response->json();
            if (! is_array($result) || ! ($result['success'] ?? false)) {
                return false;
            }

            if (($result['action'] ?? null) !== $expectedAction) {
                return false;
            }

            return (float) ($result['score'] ?? 0.0) >= $this->minScore();
        } catch (Throwable $e) {
            Log::warning('reCAPTCHA verification failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function validateOrFail(Request $request, string $expectedAction): void
    {
        if (! $this->enabled()) {
            return;
        }

        if (! $this->verify($request->input('recaptcha_token'), $expectedAction, $request->ip())) {
            throw ValidationException::withMessages([
                'recaptcha_token' => 'Security check failed. Please refresh and try again.',
            ]);
        }
    }
}
