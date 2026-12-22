<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Wish;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the single-page "Paint a Wish" app (resources/app/index.html) and
 * injects share-preview tags plus the runtime config the front end needs.
 */
class AppController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->render(null, $this->legacyNames((string) $request->query('w', '')));
    }

    /** Links shared before the backend existed carry the wish in ?w= (base64url JSON). Read the names for the share preview. */
    private function legacyNames(string $w): ?array
    {
        $w = preg_replace('/[^A-Za-z0-9_-]/', '', $w);
        if ($w === '' || strlen($w) > 4000) {
            return null;
        }
        $d = json_decode((string) base64_decode(strtr($w, '-_', '+/')), true);

        return is_array($d) ? ['from' => mb_substr(trim((string) ($d['f'] ?? 'Someone')), 0, 24), 'to' => mb_substr(trim((string) ($d['t'] ?? 'you')), 0, 24), 'w' => $w] : null;
    }

    public function show(Request $request, string $code)
    {
        $wish = Wish::where('code', $code)->first();
        if (! $wish) {
            return redirect()->route('home');
        }
        // Link-preview crawlers fetch the page too; don't count them as opens.
        if (! preg_match('/facebookexternalhit|WhatsApp|Twitterbot|TelegramBot|Slackbot|bot|crawler|spider/i', (string) $request->userAgent())) {
            $wish->increment('opens');
        }

        return $this->render($wish);
    }

    private function render(?Wish $wish, ?array $legacy = null): Response
    {
        $html = file_get_contents(resource_path('app/index.html'));
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        $names = $wish ? ['from' => $wish->from_name, 'to' => $wish->to_name] : $legacy;
        $title = $names
            ? '🎄 '.$names['from'].' painted a Christmas wish for '.$names['to'].'!'
            : '🎄 Christmas Wishes from Asian Paints Causeway';
        $desc = $names
            ? 'Tap to unwrap your wish, painted in a special Asian Paints Causeway colour.'
            : 'Pick a colour, write a wish, and send it to someone you love.';
        $pageUrl = $wish ? $wish->url() : ($legacy ? url('/').'?w='.$legacy['w'] : url('/'));
        $image = asset('og-image.jpg');

        $config = [
            'api' => url('api'),
            'home' => url('/'),
            'csrf' => csrf_token(),
            'wish' => $wish?->toClient(),
            'consent' => config('wishes.consent_text'),
            'count' => Setting::publicWishCount(),
            'interests' => array_intersect_key(config('wishes.lead_interests'), array_flip(config('wishes.lead_form_interests'))),
        ];
        $json = json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $head = <<<HTML
<meta property="og:type" content="website">
<meta property="og:site_name" content="Asian Paints Causeway">
<meta property="og:title" content="{$e($title)}">
<meta property="og:description" content="{$e($desc)}">
<meta property="og:url" content="{$e($pageUrl)}">
<meta property="og:image" content="{$e($image)}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{$e($image)}">
<link rel="canonical" href="{$e($pageUrl)}">
<script>window.APP={$json};</script>
HTML;

        return response(str_replace('<!--APP_HEAD-->', $head, $html))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-cache, private');
    }
}
