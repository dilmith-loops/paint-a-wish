<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    private function leadData(array $over = []): array
    {
        return array_merge(['name' => 'Nimali Perera', 'phone' => '077 123 4567', 'interest' => 'site_visit', 'consent' => true, 'source' => 'send'], $over);
    }

    public function test_phone_numbers_are_normalised(): void
    {
        foreach (['0771234567', '+94771234567', '94 77 123 4567', '0094771234567', '077-123-4567'] as $p) {
            $this->assertSame('+94771234567', Lead::normalisePhone($p), $p);
        }
        foreach (['0112345678', '12345', '07712345678', ''] as $p) {
            $this->assertNull(Lead::normalisePhone($p), $p);
        }
    }

    public function test_a_lead_is_captured_with_consent_record(): void
    {
        $wish = Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'm', 'shade' => 'X122']);
        $this->postJson('/api/leads', $this->leadData(['wish_id' => $wish->id, 'utm_campaign' => 'xmas']))->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertSame('+94771234567', $lead->phone);
        $this->assertSame('new', $lead->status);
        $this->assertSame($wish->id, $lead->wish_id);
        $this->assertSame('xmas', $lead->utm_campaign);
        $this->assertSame(config('wishes.consent_text'), $lead->consent_text);
        $this->assertNotNull($lead->consented_at);
    }

    public function test_lead_requires_consent_and_valid_phone(): void
    {
        $this->postJson('/api/leads', $this->leadData(['consent' => false]))->assertJsonValidationErrors('consent');
        $this->postJson('/api/leads', $this->leadData(['phone' => '011 234 5678']))->assertJsonValidationErrors('phone');
        $this->postJson('/api/leads', $this->leadData(['interest' => 'free_car']))->assertJsonValidationErrors('interest');
        $this->postJson('/api/leads', $this->leadData(['website' => 'http://spam']))->assertJsonValidationErrors('website');
        $this->assertSame(0, Lead::count());
    }

    public function test_repeat_submissions_update_instead_of_duplicating(): void
    {
        $this->postJson('/api/leads', $this->leadData())->assertCreated();
        $this->postJson('/api/leads', $this->leadData(['phone' => '+94771234567', 'city' => 'Kandy']))->assertCreated();
        $this->assertSame(1, Lead::count());
        $this->assertSame('Kandy', Lead::first()->city);
    }

    public function test_admin_pages_need_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/leads')->assertRedirect('/admin/login');
        $this->get('/admin/leads/export')->assertRedirect('/admin/login');
    }

    public function test_there_is_no_public_admin_signup(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Sign in')->assertDontSee('Create the first admin');
        $this->post('/admin/setup', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'a-long-password'])->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_admin_create_command_generates_a_password_that_works(): void
    {
        $this->artisan('admin:create', ['email' => 'ops@example.com', 'name' => 'Ops', '--generate' => true])->assertSuccessful();
        $user = User::where('email', 'ops@example.com')->firstOrFail();
        $this->assertNotSame('', $user->password);
        $this->post('/admin/login', ['email' => 'ops@example.com', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_list_update_and_export_leads(): void
    {
        $admin = User::factory()->create();
        $this->postJson('/api/leads', $this->leadData())->assertCreated();
        $lead = Lead::first();

        // Lists show who and what, never the phone or email; the lead's own page has the contact details.
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Nimali')->assertDontSee('+94771234567');
        $this->actingAs($admin)->get('/admin/leads?q=Nimali')->assertOk()->assertSee('Nimali Perera')->assertDontSee('+94771234567');
        $this->actingAs($admin)->get('/admin/leads?q=0771234567')->assertOk()->assertSee('Nimali Perera');
        $this->actingAs($admin)->get('/admin/leads?status=converted')->assertOk()->assertDontSee('Nimali Perera');
        $this->actingAs($admin)->get('/admin/leads/'.$lead->id)->assertOk()->assertSee('Nimali Perera')->assertSee('+94771234567');

        $this->actingAs($admin)->put('/admin/leads/'.$lead->id, ['status' => 'contacted', 'notes' => 'Call on Monday'])->assertRedirect();
        $this->assertSame('contacted', $lead->fresh()->status);

        $csv = $this->actingAs($admin)->get('/admin/leads/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Nimali Perera', $csv);
        $this->assertStringContainsString('+94771234567', $csv);

        $this->actingAs($admin)->get('/admin/wishes')->assertOk();
        $this->actingAs($admin)->get('/admin/leads')->assertOk()->assertSee(route('admin.leads.destroy', $lead), false);
        $this->actingAs($admin)->delete('/admin/leads/'.$lead->id)->assertRedirect();
        $this->assertSame(0, Lead::count());
    }

    public function test_admin_can_hide_a_wish_from_the_tree(): void
    {
        $admin = User::factory()->create();
        $wish = Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'rude', 'shade' => 'X122']);
        $this->actingAs($admin)->post('/admin/wishes/'.$wish->id.'/toggle')->assertRedirect();
        $this->assertTrue($wish->fresh()->hidden);
        $this->getJson('/api/tree')->assertJsonCount(0, 'items');
    }

    public function test_admin_can_delete_a_wish_while_keeping_linked_leads(): void
    {
        $admin = User::factory()->create();
        $wish = Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'bye', 'shade' => 'X122']);
        $lead = Lead::create([
            'name' => 'Nimali',
            'phone' => '+94771234567',
            'interest' => 'site_visit',
            'source' => 'wish_reveal',
            'status' => 'new',
            'wish_id' => $wish->id,
            'consent_text' => config('wishes.consent_text'),
            'consented_at' => now(),
        ]);

        // Unauthenticated delete is redirected to login
        $this->delete('/admin/wishes/'.$wish->id)->assertRedirect('/admin/login');
        $this->assertDatabaseHas('wishes', ['id' => $wish->id]);

        $this->actingAs($admin)->get('/admin/wishes')->assertOk()->assertSee(route('admin.wishes.destroy', $wish), false);
        $this->actingAs($admin)->from('/admin/wishes')->delete('/admin/wishes/'.$wish->id)->assertRedirect('/admin/wishes');
        $this->assertDatabaseMissing('wishes', ['id' => $wish->id]);
        $this->assertDatabaseHas('leads', ['id' => $lead->id, 'wish_id' => null]);
    }

    public function test_site_visit_form_cannot_submit_the_contact_type(): void
    {
        $this->postJson('/api/leads', $this->leadData(['interest' => 'wish_sender']))->assertJsonValidationErrors('interest');
    }

    public function test_the_removed_contact_sheet_endpoint_no_longer_takes_leads(): void
    {
        $this->postJson('/api/contact', ['phone' => '0771234567', 'consent' => true])->assertNotFound();
        $this->assertSame(0, Lead::count());
    }
}
