<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\Wish;
use App\Support\ClientMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WishController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'to' => ['required', 'string', 'max:24'],
            'from' => ['required', 'string', 'max:24'],
            'message' => ['required', 'string', 'max:140'],
            'shade' => ['required', 'string', Rule::in(array_keys(config('wishes.shades')))],
            'on_tree' => ['boolean'],
            'reply_to' => ['nullable', 'string', 'max:16'],
            'website' => ['nullable', 'max:0'], // honeypot: real users never see this field
        ]);

        $wish = Wish::create([
            'to_name' => trim(strip_tags($data['to'])),
            'from_name' => trim(strip_tags($data['from'])),
            'message' => trim(strip_tags($data['message'])),
            'shade' => $data['shade'],
            'on_tree' => $data['on_tree'] ?? true,
            'reply_to_id' => ! empty($data['reply_to']) ? Wish::where('code', $data['reply_to'])->value('id') : null,
            'ip_hash' => ClientMeta::ipHash($request),
            ...ClientMeta::utm($request),
        ]);

        // Link the wish to the phone/email given in the "Paint a wish" sheet, and use their name.
        if ($lead = Lead::find($request->session()->get('contact_lead_id'))) {
            $lead->forceFill(['wish_id' => $wish->id, 'name' => $lead->name ?: $wish->from_name])->save();
        }

        return response()->json([
            'id' => $wish->id,
            'code' => $wish->code,
            'url' => $wish->url(),
            'count' => $this->count(),
        ], 201);
    }

    /** Public tree: newest wishes that are on the tree and not hidden, oldest first. Never returns names or messages. */
    public function tree(): JsonResponse
    {
        $items = Wish::onTree()->latest('id')->take(config('wishes.tree_size'))->get(['id', 'shade'])
            ->reverse()->values()->map(fn (Wish $w) => ['id' => $w->id, 's' => $w->shade]);

        return response()->json(['count' => $this->count(), 'items' => $items])
            ->header('Cache-Control', 'no-store');
    }

    private function count(): int
    {
        return Setting::publicWishCount();
    }
}
