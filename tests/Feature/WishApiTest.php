<?php

namespace Tests\Feature;

use App\Models\Wish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishApiTest extends TestCase
{
    use RefreshDatabase;

    private function wishData(array $over = []): array
    {
        return array_merge(['to' => 'Amma', 'from' => 'Kasun', 'message' => 'Merry Christmas!', 'shade' => 'X103', 'on_tree' => true], $over);
    }

    public function test_a_wish_is_saved_and_gets_a_short_link(): void
    {
        $res = $this->postJson('/api/wishes', $this->wishData(['utm_source' => 'facebook']))->assertCreated();

        $wish = Wish::firstOrFail();
        $this->assertSame('Amma', $wish->to_name);
        $this->assertSame('facebook', $wish->utm_source);
        $this->assertNotNull($wish->ip_hash);
        $res->assertJson(['id' => $wish->id, 'code' => $wish->code, 'url' => url('w/'.$wish->code), 'count' => 1]);
    }

    public function test_validation_and_honeypot(): void
    {
        $this->postJson('/api/wishes', $this->wishData(['message' => str_repeat('a', 141)]))->assertUnprocessable();
        $this->postJson('/api/wishes', $this->wishData(['shade' => 'NOPE']))->assertUnprocessable();
        $this->postJson('/api/wishes', $this->wishData(['website' => 'spam']))->assertUnprocessable();
        $this->assertSame(0, Wish::count());
    }

    public function test_html_is_stripped(): void
    {
        $this->postJson('/api/wishes', $this->wishData(['to' => '<b>Amma</b>']))->assertCreated();
        $this->assertSame('Amma', Wish::first()->to_name);
    }

    public function test_reply_links_to_the_original(): void
    {
        $orig = Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'm', 'shade' => 'X122']);
        $this->postJson('/api/wishes', $this->wishData(['reply_to' => $orig->code]))->assertCreated();
        $this->assertSame($orig->id, Wish::latest('id')->first()->reply_to_id);
    }

    public function test_tree_shows_only_colours_of_visible_on_tree_wishes(): void
    {
        Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'secret', 'shade' => '7653']);
        Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'm', 'shade' => '8100', 'on_tree' => false]);
        Wish::create(['to_name' => 'A', 'from_name' => 'B', 'message' => 'm', 'shade' => '8063', 'hidden' => true]);

        $res = $this->getJson('/api/tree')->assertOk();
        $res->assertJsonPath('count', 3)->assertJsonCount(1, 'items')->assertJsonPath('items.0.s', '7653');
        $this->assertStringNotContainsString('secret', $res->getContent());
    }

    public function test_wish_page_injects_the_wish_and_counts_opens_but_not_crawlers(): void
    {
        $wish = Wish::create(['to_name' => 'Amma', 'from_name' => 'Kasun', 'message' => 'Hi', 'shade' => 'X122']);

        $this->get('/w/'.$wish->code)->assertOk()
            ->assertSee('Kasun painted a Christmas wish for Amma', false)
            ->assertSee('window.APP=', false);
        $this->withHeader('User-Agent', 'facebookexternalhit/1.1')->get('/w/'.$wish->code)->assertOk();
        $this->assertSame(1, $wish->fresh()->opens);

        $this->get('/w/NOPE123')->assertRedirect('/');
    }

    public function test_names_are_escaped_in_share_tags(): void
    {
        $wish = Wish::create(['to_name' => '"><script>x</script>', 'from_name' => 'K', 'message' => 'Hi', 'shade' => 'X122']);
        $html = $this->get('/w/'.$wish->code)->getContent();
        $this->assertStringNotContainsString('"><script>x', $html);
    }

    public function test_any_catalogue_shade_can_be_picked(): void
    {
        $this->assertGreaterThan(1300, count(config('wishes.shades')));
        $this->postJson('/api/wishes', $this->wishData(['shade' => '9522']))->assertCreated();
        $this->assertSame('River Sand', Wish::latest('id')->first()->shadeInfo()['name']);
        $this->postJson('/api/wishes', $this->wishData(['shade' => 3]))->assertUnprocessable();
    }

    public function test_google_analytics_tag_renders_only_on_public_pages_when_configured(): void
    {
        config(['services.google_analytics.measurement_id' => null]);
        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com/gtag/js', false);

        config(['services.google_analytics.measurement_id' => 'G-JM66NHSR76']);
        $this->get('/')->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-JM66NHSR76', false)
            ->assertSee("gtag('config','G-JM66NHSR76')", false);
        $this->get('/admin/login')->assertOk()->assertDontSee('googletagmanager.com/gtag/js', false);

        config(['services.google_analytics.measurement_id' => "G-BAD'><script>alert(1)</script>"]);
        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com/gtag/js', false);
    }
}
