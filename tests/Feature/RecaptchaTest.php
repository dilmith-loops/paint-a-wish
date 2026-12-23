<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private function enableRecaptcha(float $minScore = 0.5): void
    {
        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
            'services.recaptcha.min_score' => $minScore,
        ]);
    }

    private function wishPayload(array $override = []): array
    {
        return array_merge([
            'to' => 'Amma',
            'from' => 'Kasun',
            'message' => 'Merry Christmas!',
            'shade' => 'X122',
            'on_tree' => true,
        ], $override);
    }

    private function leadPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Nimali Perera',
            'phone' => '0771234567',
            'interest' => 'site_visit',
            'consent' => true,
        ], $override);
    }

    public function test_recaptcha_is_disabled_when_keys_are_empty(): void
    {
        config(['services.recaptcha.site_key' => null, 'services.recaptcha.secret_key' => null]);

        $this->get('/')->assertOk()->assertDontSee('google.com/recaptcha/api.js', false);
        $this->get('/admin/login')->assertOk()->assertDontSee('google.com/recaptcha/api.js', false);
        $this->postJson('/api/wishes', $this->wishPayload())->assertCreated();
        $this->postJson('/api/leads', $this->leadPayload())->assertCreated();
    }

    public function test_recaptcha_script_renders_when_enabled(): void
    {
        $this->enableRecaptcha();

        $this->get('/')->assertOk()
            ->assertSee('https://www.google.com/recaptcha/api.js?render=test-site-key', false)
            ->assertSee('"recaptchaKey":"test-site-key"', false);
        $this->get('/admin/login')->assertOk()
            ->assertSee('https://www.google.com/recaptcha/api.js?render=test-site-key', false)
            ->assertSee('name="recaptcha_token"', false);
    }

    public function test_wish_submission_verifies_recaptcha_v3(): void
    {
        $this->enableRecaptcha(0.5);

        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => fn ($request) => match ($request['response']) {
            'tok-low' => Http::response(['success' => true, 'score' => 0.1, 'action' => 'wish']),
            'tok-wrong' => Http::response(['success' => true, 'score' => 0.9, 'action' => 'lead']),
            'tok-ok' => Http::response(['success' => true, 'score' => 0.9, 'action' => 'wish']),
            default => Http::response(['success' => false]),
        }]);

        // Missing token is rejected
        $this->postJson('/api/wishes', $this->wishPayload())->assertJsonValidationErrors('recaptcha_token');
        $this->assertSame(0, Wish::count());

        // Low score is rejected
        $this->postJson('/api/wishes', $this->wishPayload(['recaptcha_token' => 'tok-low']))
            ->assertJsonValidationErrors('recaptcha_token');
        $this->assertSame(0, Wish::count());

        // Wrong action is rejected
        $this->postJson('/api/wishes', $this->wishPayload(['recaptcha_token' => 'tok-wrong']))
            ->assertJsonValidationErrors('recaptcha_token');
        $this->assertSame(0, Wish::count());

        // Valid token passes
        $this->postJson('/api/wishes', $this->wishPayload(['recaptcha_token' => 'tok-ok']))->assertCreated();
        $this->assertSame(1, Wish::count());
    }

    public function test_lead_submission_verifies_recaptcha_v3(): void
    {
        $this->enableRecaptcha(0.5);

        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => fn ($request) => match ($request['response']) {
            'tok-ok' => Http::response(['success' => true, 'score' => 0.8, 'action' => 'lead']),
            default => Http::response(['success' => false]),
        }]);

        $this->postJson('/api/leads', $this->leadPayload(['recaptcha_token' => 'tok-bad']))
            ->assertJsonValidationErrors('recaptcha_token');
        $this->assertSame(0, Lead::count());

        $this->postJson('/api/leads', $this->leadPayload(['recaptcha_token' => 'tok-ok']))->assertCreated();
        $this->assertSame(1, Lead::count());
    }

    public function test_admin_login_verifies_recaptcha_v3(): void
    {
        $this->enableRecaptcha(0.5);
        $user = User::factory()->create(['email' => 'admin@example.com', 'password' => 'strong-password-123']);

        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => fn ($request) => match ($request['response']) {
            'tok-low' => Http::response(['success' => true, 'score' => 0.2, 'action' => 'admin_login']),
            'tok-ok' => Http::response(['success' => true, 'score' => 0.9, 'action' => 'admin_login']),
            default => Http::response(['success' => false]),
        }]);

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'strong-password-123',
            'recaptcha_token' => 'tok-low',
        ])->assertSessionHasErrors('recaptcha_token');
        $this->assertGuest();

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'strong-password-123',
            'recaptcha_token' => 'tok-ok',
        ])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }
}
