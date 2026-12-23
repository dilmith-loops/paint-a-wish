<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Wish;
use App\Services\RecaptchaService;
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
        // Old ?w= links carried the whole wish in the address, so nobody could moderate them. They no longer open.
        return $this->render(null);
    }

    public function show(Request $request, string $code)
    {
        $wish = Wish::where('code', $code)->first();
        if (! $wish) {
            return redirect()->route('home');
        }
        // Hidden by an admin: the link stops working too, with a short note instead of the wish.
        if ($wish->hidden) {
            return $this->render(null, unavailable: true)->setStatusCode(410);
        }
        // Link-preview crawlers fetch the page too; don't count them as opens.
        if (! preg_match('/facebookexternalhit|WhatsApp|Twitterbot|TelegramBot|Slackbot|bot|crawler|spider/i', (string) $request->userAgent())) {
            $wish->increment('opens');
        }

        return $this->render($wish);
    }

    private function render(?Wish $wish, bool $unavailable = false): Response
    {
        $html = file_get_contents(resource_path('app/index.html'));
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        $names = $wish ? ['from' => $wish->from_name, 'to' => $wish->to_name] : null;
        $title = $names
            ? '🎄 '.$names['from'].' painted a Christmas wish for '.$names['to'].'!'
            : '🎄 Christmas Wishes from Asian Paints Causeway';
        $desc = $names
            ? 'Tap to unwrap your wish, painted in a special Asian Paints Causeway colour.'
            : 'Pick a colour, write a wish, and send it to someone you love.';
        $pageUrl = $wish ? $wish->url() : url('/');
        $image = asset('og-image.jpg');

        $recaptcha = app(RecaptchaService::class);
        $recaptchaKey = $recaptcha->enabled() ? $recaptcha->siteKey() : null;

        $config = [
            'api' => url('api'),
            'home' => url('/'),
            'csrf' => csrf_token(),
            'wish' => $wish?->toClient(),
            'unavailable' => $unavailable,
            'consent' => config('wishes.consent_text'),
            'count' => Setting::publicWishCount(),
            'recaptchaKey' => $recaptchaKey,
            'interests' => array_intersect_key(config('wishes.lead_interests'), array_flip(config('wishes.lead_form_interests'))),
        ];
        $json = json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $gaId = trim((string) config('services.google_analytics.measurement_id', ''));
        $gaHead = '';
        if ($gaId !== '' && preg_match('/^G-[A-Z0-9]+$/i', $gaId)) {
            $safeGa = $e($gaId);
            $gaHead = <<<HTML

<script async src="https://www.googletagmanager.com/gtag/js?id={$safeGa}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$safeGa}');</script>
HTML;
        }

        $recaptchaHead = '';
        if ($recaptchaKey) {
            $safeSiteKey = $e($recaptchaKey);
            $recaptchaHead = "\n<script src=\"https://www.google.com/recaptcha/api.js?render={$safeSiteKey}\"></script>";
        }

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
<script>window.APP={$json};</script>{$gaHead}{$recaptchaHead}
HTML;

        return response(str_replace('<!--APP_HEAD-->', $head, $html))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-cache, private');
    }
}
