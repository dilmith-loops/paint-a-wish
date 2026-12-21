<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Support\ClientMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20', function ($attr, $value, $fail) {
                if (! Lead::normalisePhone($value)) {
                    $fail('Please enter a valid Sri Lankan mobile number.');
                }
            }],
            'email' => ['nullable', 'email', 'max:120'],
            'city' => ['nullable', 'string', 'max:60'],
            'interest' => ['required', Rule::in(config('wishes.lead_form_interests'))],
            'source' => ['nullable', Rule::in(['send', 'reveal', 'tree', 'home'])],
            'wish_id' => ['nullable', 'integer', 'exists:wishes,id'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);

        $phone = Lead::normalisePhone($data['phone']);

        // Same person submitting twice in a day: update their lead instead of creating a duplicate.
        $lead = Lead::where('phone', $phone)->where('interest', $data['interest'])
            ->where('created_at', '>=', now()->subDay())->first() ?? new Lead(['status' => 'new']);

        $lead->fill([
            'name' => trim(strip_tags($data['name'])),
            'phone' => $phone,
            'email' => $data['email'] ?? null,
            'city' => isset($data['city']) ? trim(strip_tags($data['city'])) : null,
            'interest' => $data['interest'],
            'source' => $data['source'] ?? 'send',
            'wish_id' => $data['wish_id'] ?? $lead->wish_id,
            'consent_text' => config('wishes.consent_text'),
            'consented_at' => now(),
            'ip_hash' => ClientMeta::ipHash($request),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ...ClientMeta::utm($request),
        ])->save();

        return response()->json(['ok' => true], 201);
    }

    /**
     * Phone (required) and email (optional), asked before someone paints a wish.
     * The lead is remembered in the session so the wish they paint next is linked to it.
     */
    public function contact(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20', function ($attr, $value, $fail) {
                if (! Lead::normalisePhone($value)) {
                    $fail('Please enter a valid Sri Lankan mobile number.');
                }
            }],
            'email' => ['nullable', 'email', 'max:120'],
            'source' => ['nullable', Rule::in(['home', 'reveal'])], // home button, or "Paint a wish back" after opening a wish
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);
        $phone = Lead::normalisePhone($data['phone']);

        // One contact per phone number: coming back later updates it instead of duplicating.
        $lead = Lead::where('phone', $phone)->where('interest', 'wish_sender')->first()
            ?? new Lead(['status' => 'new', 'interest' => 'wish_sender', 'source' => $data['source'] ?? 'home']);
        $lead->fill([
            'phone' => $phone,
            'email' => $data['email'] ?? $lead->email,
            'consent_text' => config('wishes.consent_text'),
            'consented_at' => now(),
            'ip_hash' => ClientMeta::ipHash($request),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ...array_filter(ClientMeta::utm($request)),
        ])->save();
        $request->session()->put('contact_lead_id', $lead->id);

        return response()->json(['ok' => true], 201);
    }
}
