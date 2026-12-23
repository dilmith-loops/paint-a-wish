<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\LeadController;
use App\Models\Lead;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Regression tests for the findings fixed after the 22 Dec 2026 security audit. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function failLogin(string $email, string $fakeIp)
    {
        return $this->withHeader('X-Forwarded-For', $fakeIp)
            ->post('/admin/login', ['email' => $email, 'password' => 'wrong-guess']);
    }

    // H1: a visitor-supplied X-Forwarded-For header must not reset the login lockout.
    public function test_faking_the_ip_header_does_not_get_round_the_login_lockout(): void
    {
        User::factory()->create(['email' => 'admin@example.com']);
        for ($i = 1; $i <= 5; $i++) {
            $this->failLogin('admin@example.com', "198.51.100.$i")->assertSessionHasErrors('email');
        }
        $this->from('/admin/login')->followingRedirects()->withHeader('X-Forwarded-For', '203.0.113.99')
            ->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'wrong-guess'])
            ->assertSee('Too many attempts');
    }

    // H1: even from many real addresses, one account gets at most 10 guesses an hour.
    public function test_one_account_is_locked_after_ten_failures_from_anywhere(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com', 'password' => 'right-password-123']);
        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.$i"])
                ->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'wrong-guess']);
        }
        // the right password from a fresh address is refused until the hour is up
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'right-password-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotNull($user);
    }

    // M2: exported text that starts like a formula is kept as text.
    public function test_csv_export_neutralises_formulas(): void
    {
        foreach (['=HYPERLINK("http://x","Click")', '+1+1', '-2', '@SUM(A1)', "\tx"] as $bad) {
            $this->assertStringStartsWith("'", LeadController::cell($bad), $bad);
        }
        $this->assertSame('Nimali', LeadController::cell('Nimali'));
        $this->assertNull(LeadController::cell(null));

        $this->postJson('/api/leads?utm_campaign=%3Dcmd', [
            'name' => '=HYPERLINK("http://evil","Open")', 'phone' => '0771234567', 'interest' => 'site_visit', 'consent' => true, 'city' => '@Colombo',
        ])->assertCreated();
        $csv = $this->actingAs(User::factory()->create())->get('/admin/leads/export')->streamedContent();
        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://evil\"\",\"\"Open\"\")\"", $csv);
        $this->assertStringContainsString("'@Colombo", $csv);
        $this->assertStringContainsString('+94771234567', $csv);       // phone untouched
        $this->assertStringNotContainsString(',=', $csv);
    }

    // M4: old ?w= links no longer put visitor-chosen names under the brand.
    public function test_old_style_links_do_not_show_their_names(): void
    {
        $w = rtrim(strtr(base64_encode(json_encode(['t' => 'Victim', 'f' => 'Spammer', 'm' => 'Buy now', 's' => 0])), '+/', '-_'), '=');
        $this->get('/?w='.$w)->assertOk()->assertDontSee('Spammer')->assertDontSee('Victim')
            ->assertSee('Christmas Wishes from Asian Paints Causeway', false);
    }

    // M4: hiding a wish also stops its link from showing it.
    public function test_hidden_wish_links_no_longer_open(): void
    {
        $wish = Wish::create(['to_name' => 'Amma', 'from_name' => 'Zebedee', 'message' => 'Something rude', 'shade' => 'X122']);
        $this->get('/w/'.$wish->code)->assertOk()->assertSee('Zebedee');

        $wish->update(['hidden' => true]);
        $res = $this->get('/w/'.$wish->code);
        $res->assertStatus(410)->assertDontSee('Something rude')->assertDontSee('Zebedee');
        $this->assertStringContainsString('"unavailable":true', $res->getContent());
    }

    // L3: the removed "Before you paint" sheet's endpoint is gone.
    public function test_contact_endpoint_is_gone(): void
    {
        $this->postJson('/api/contact', ['phone' => '0771234567', 'consent' => true])->assertNotFound();
        $this->assertSame(0, Lead::count());
    }

    public function test_admin_is_unrestricted_when_allowed_ips_is_empty(): void
    {
        config(['wishes.admin_allowed_ips' => []]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
            ->get('/admin/login')
            ->assertOk();
    }

    public function test_admin_is_restricted_to_allowed_ips_and_cidrs(): void
    {
        config(['wishes.admin_allowed_ips' => ['203.0.113.10', '198.51.100.0/24']]);
        $user = User::factory()->create();

        // Allowed exact IP (guest)
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/admin/login')
            ->assertOk();

        // Allowed CIDR IP (guest)
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.55'])
            ->get('/admin/login')
            ->assertOk();

        // Blocked IP gets the custom 404 page (GET login, POST login)
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
            ->get('/admin/login')
            ->assertNotFound()
            ->assertSee('This page drifted off the tree');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
            ->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertNotFound()
            ->assertSee('This page drifted off the tree');

        // Spoofed X-Forwarded-For does not bypass the allowlist
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
            ->withHeader('X-Forwarded-For', '203.0.113.10')
            ->get('/admin/login')
            ->assertNotFound();

        // Unknown public route renders the same animated 404 page
        $this->get('/route-that-does-not-exist')
            ->assertNotFound()
            ->assertSee('This page drifted off the tree');

        // Public routes stay accessible from blocked IPs
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
            ->get('/')
            ->assertOk();

        // Authenticated requests respect the allowlist too
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/admin')
            ->assertOk();
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
            ->get('/admin')
            ->assertNotFound();
    }
}
