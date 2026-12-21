<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Wish;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'real' => Wish::count(),
            'shown' => Setting::publicWishCount(),
            'offset' => Setting::countOffset(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'wish_count' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], [], ['wish_count' => 'number to show']);

        // Store the difference, so wishes painted from now on keep adding to the number.
        Setting::put('wish_count_offset', (int) $data['wish_count'] - Wish::count());

        return redirect()->route('admin.settings')
            ->with('status', 'The home page now shows '.number_format((int) $data['wish_count']).' wishes painted.');
    }
}
