<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Models\Wish;
use App\Support\Csv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWishesTest extends TestCase
{
    use RefreshDatabase;

    private function wish(array $over = []): Wish
    {
        return Wish::create(array_merge(['to_name' => 'Amma', 'from_name' => 'Kasun', 'message' => 'Merry Christmas', 'shade' => 'X122'], $over));
    }

    public function test_admin_pages_need_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/wishes')->assertRedirect('/admin/login');
        $this->get('/admin/wishes/export')->assertRedirect('/admin/login');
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
        $this->assertNotSame('', User::where('email', 'ops@example.com')->firstOrFail()->password);
        $this->post('/admin/login', ['email' => 'ops@example.com', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_leads_are_gone_from_the_admin_and_the_public_api(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('Leads')->assertSee('Latest wishes');
        $this->actingAs($admin)->get('/admin/leads')->assertNotFound();
        $this->actingAs($admin)->get('/admin/leads/export')->assertNotFound();
        $this->postJson('/api/leads', ['name' => 'N', 'phone' => '0771234567', 'interest' => 'site_visit', 'consent' => true])->assertNotFound();
        $this->postJson('/api/contact', ['phone' => '0771234567', 'consent' => true])->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('Book a free site visit')->assertDontSee('id="s-lead"', false);
        $this->assertSame(0, Lead::count());
    }

    public function test_wishes_can_be_searched_and_filtered(): void
    {
        $admin = User::factory()->create();
        $first = $this->wish(['to_name' => 'Nimali', 'message' => 'Happy holidays']);
        $this->wish(['to_name' => 'Roy', 'reply_to_id' => $first->id]);
        $this->wish(['to_name' => 'Hidden Harry', 'hidden' => true]);
        $this->wish(['to_name' => 'Private Pat', 'on_tree' => false]);
        $old = $this->wish(['to_name' => 'Old Olga']);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $get = fn (string $q) => $this->actingAs($admin)->get('/admin/wishes'.$q)->assertOk();
        $get('')->assertSee('Nimali')->assertSee('Roy')->assertSee('Hidden Harry')->assertSee('Export CSV');
        $get('?q=holidays')->assertSee('Nimali')->assertDontSee('Roy')->assertSee('Export CSV (filtered)');
        $get('?q='.$first->code)->assertSee('Nimali')->assertDontSee('Roy');
        $get('?type=reply')->assertSee('Roy')->assertDontSee('Nimali');
        $get('?type=original')->assertSee('Nimali')->assertDontSee('>Roy<', false);
        $get('?status=hidden')->assertSee('Hidden Harry')->assertDontSee('Nimali');
        $get('?status=private')->assertSee('Private Pat')->assertDontSee('Nimali');
        $get('?status=tree')->assertSee('Nimali')->assertDontSee('Hidden Harry')->assertDontSee('Private Pat');
        $get('?from='.now()->subDays(2)->toDateString())->assertSee('Nimali')->assertDontSee('Old Olga');
        $get('?to='.now()->subDays(5)->toDateString())->assertSee('Old Olga')->assertDontSee('Nimali');
        $get('?from=not-a-date')->assertSee('Old Olga');   // bad dates are ignored, not an error
    }

    public function test_export_follows_the_filters_and_keeps_sinhala(): void
    {
        $admin = User::factory()->create();
        $this->wish(['to_name' => 'අම්මා', 'message' => 'සුභ නත්තලක් වේවා!', 'shade' => '7653', 'utm_source' => 'facebook']);
        $this->wish(['to_name' => 'Hidden Harry', 'hidden' => true]);

        $res = $this->actingAs($admin)->get('/admin/wishes/export')->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('paint-a-wish-wishes-', $res->headers->get('Content-Disposition'));
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('ID,Date,To,From,Message,Shade,"Shade code",Type,"Reply to",Status,Opens,Link', $csv);
        $this->assertStringContainsString('සුභ නත්තලක් වේවා!', $csv);
        $this->assertStringContainsString('"Jolly Holly",7653', $csv);
        $this->assertStringContainsString('facebook', $csv);
        $this->assertStringContainsString('Hidden Harry', $csv);

        $filtered = $this->actingAs($admin)->get('/admin/wishes/export?status=hidden')->streamedContent();
        $this->assertStringContainsString('Hidden Harry', $filtered);
        $this->assertStringNotContainsString('අම්මා', $filtered);
    }

    public function test_export_neutralises_spreadsheet_formulas(): void
    {
        foreach (['=HYPERLINK("http://x","Click")', '+1+1', '-2', '@SUM(A1)', "\tx"] as $bad) {
            $this->assertStringStartsWith("'", Csv::cell($bad), $bad);
        }
        $this->assertSame('Nimali', Csv::cell('Nimali'));
        $this->assertNull(Csv::cell(null));

        $this->wish(['to_name' => '=HYPERLINK("http://evil","Open")', 'utm_campaign' => '@cmd']);
        $csv = $this->actingAs(User::factory()->create())->get('/admin/wishes/export')->streamedContent();
        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://evil\"\",\"\"Open\"\")\"", $csv);
        $this->assertStringContainsString("'@cmd", $csv);
        $this->assertStringNotContainsString(',=', $csv);
    }

    public function test_admin_can_hide_a_wish_from_the_tree(): void
    {
        $admin = User::factory()->create();
        $wish = $this->wish(['message' => 'rude']);
        $this->actingAs($admin)->post('/admin/wishes/'.$wish->id.'/toggle')->assertRedirect();
        $this->assertTrue($wish->fresh()->hidden);
        $this->getJson('/api/tree')->assertJsonCount(0, 'items');
    }

    public function test_admin_can_delete_a_wish_while_keeping_old_lead_records(): void
    {
        $admin = User::factory()->create();
        $wish = $this->wish(['message' => 'bye']);
        $lead = Lead::create(['name' => 'Nimali', 'phone' => '+94771234567', 'interest' => 'site_visit', 'source' => 'reveal',
            'status' => 'new', 'wish_id' => $wish->id, 'consent_text' => 'x', 'consented_at' => now()]);

        $this->delete('/admin/wishes/'.$wish->id)->assertRedirect('/admin/login');
        $this->assertDatabaseHas('wishes', ['id' => $wish->id]);

        $this->actingAs($admin)->get('/admin/wishes')->assertOk()->assertSee(route('admin.wishes.destroy', $wish), false);
        $this->actingAs($admin)->from('/admin/wishes')->delete('/admin/wishes/'.$wish->id)->assertRedirect('/admin/wishes');
        $this->assertDatabaseMissing('wishes', ['id' => $wish->id]);
        $this->assertDatabaseHas('leads', ['id' => $lead->id, 'wish_id' => null]);
    }
}
