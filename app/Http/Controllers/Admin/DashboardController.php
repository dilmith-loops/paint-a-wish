<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Wish;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = Carbon::today();
        $days = 14;
        $from = Carbon::today()->subDays($days - 1);

        $series = function ($model) use ($from) {
            return $model::where('created_at', '>=', $from)
                ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
        };
        $wishDays = $series(Wish::class);
        $leadDays = $series(Lead::class);
        $chart = collect(range(0, $days - 1))->map(function ($i) use ($from, $wishDays, $leadDays) {
            $d = $from->copy()->addDays($i)->toDateString();

            return ['date' => $d, 'wishes' => (int) ($wishDays[$d] ?? 0), 'leads' => (int) ($leadDays[$d] ?? 0)];
        });

        // the 12 most-wished shades; topped up with the Christmas picks (at 0) early in the campaign
        $all = config('wishes.shades');
        $counts = Wish::selectRaw('shade, COUNT(*) as c')->groupBy('shade')->orderByDesc('c')->limit(12)->pluck('c', 'shade');
        $codes = $counts->keys()->merge(config('wishes.legacy_shades'))->unique()->filter(fn ($c) => isset($all[$c]))->take(12);
        $shades = $codes->map(fn ($c) => $all[$c] + ['c' => (int) ($counts[$c] ?? 0)])->sortByDesc('c')->values();

        return view('admin.dashboard', [
            'stats' => [
                'wishes' => Wish::count(),
                'wishesToday' => Wish::where('created_at', '>=', $today)->count(),
                'replies' => Wish::whereNotNull('reply_to_id')->count(),
                'opens' => (int) Wish::sum('opens'),
                'leads' => Lead::count(),
                'leadsToday' => Lead::where('created_at', '>=', $today)->count(),
                'leadsNew' => Lead::where('status', 'new')->count(),
                'converted' => Lead::where('status', 'converted')->count(),
            ],
            'chart' => $chart,
            'shades' => $shades,
            'recentLeads' => Lead::with('wish')->latest()->take(8)->get(),
        ]);
    }
}
