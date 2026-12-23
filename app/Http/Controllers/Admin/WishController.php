<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wish;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class WishController extends Controller
{
    public function index(Request $request)
    {
        $wishes = Wish::query()
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = '%'.trim($request->input('q')).'%';
                $q->where(fn (Builder $w) => $w->where('to_name', 'like', $term)->orWhere('from_name', 'like', $term)->orWhere('message', 'like', $term));
            })
            ->when($request->input('view') === 'hidden', fn (Builder $q) => $q->where('hidden', true))
            ->withCount('leads')->latest()->paginate(30)->withQueryString();

        return view('admin.wishes.index', ['wishes' => $wishes, 'filters' => $request->only(['q', 'view'])]);
    }

    /** Moderation: hide/show a wish's colour on the public tree. */
    public function toggle(Wish $wish)
    {
        $wish->update(['hidden' => ! $wish->hidden]);

        return back()->with('status', $wish->hidden ? 'Wish hidden from the tree.' : 'Wish shown on the tree again.');
    }

    /** Permanently delete a wish (linked leads and replies keep their records with null foreign keys). */
    public function destroy(Wish $wish)
    {
        $wish->delete();

        return back()->with('status', 'Wish deleted.');
    }
}
