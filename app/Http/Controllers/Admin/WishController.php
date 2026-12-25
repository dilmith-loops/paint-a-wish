<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wish;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WishController extends Controller
{
    public const STATUSES = ['tree' => 'On the tree', 'private' => 'Private (not on tree)', 'hidden' => 'Hidden'];

    public const TYPES = ['original' => 'New wishes', 'reply' => 'Replies'];

    public function index(Request $request)
    {
        $wishes = $this->filtered($request)->with('replyTo:id,code')->latest('id')->paginate(30)->withQueryString();

        return view('admin.wishes.index', [
            'wishes' => $wishes,
            'filters' => $this->filters($request),
            'statuses' => self::STATUSES,
            'types' => self::TYPES,
        ]);
    }

    /** CSV of the wishes matching the current filters. Opens in Excel with Sinhala and Tamil intact. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('replyTo:id,code')->latest('id');
        $name = 'paint-a-wish-wishes-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Sinhala/Tamil correctly
            fputcsv($out, ['ID', 'Date', 'To', 'From', 'Message', 'Shade', 'Shade code', 'Type', 'Reply to', 'Status', 'Opens', 'Link',
                'UTM source', 'UTM medium', 'UTM campaign']);
            $query->chunk(500, function ($wishes) use ($out) {
                foreach ($wishes as $w) {
                    $s = $w->shadeInfo();
                    fputcsv($out, [
                        $w->id, $w->created_at->format('Y-m-d H:i'), Csv::cell($w->to_name), Csv::cell($w->from_name), Csv::cell($w->message),
                        $s['name'], $s['code'], $w->reply_to_id ? 'Reply' : 'New wish', $w->replyTo?->url(), self::statusOf($w), $w->opens, $w->url(),
                        Csv::cell($w->utm_source), Csv::cell($w->utm_medium), Csv::cell($w->utm_campaign),
                    ]);
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Moderation: hide/show a wish (hidden wishes leave the tree and their link stops working). */
    public function toggle(Wish $wish)
    {
        $wish->update(['hidden' => ! $wish->hidden]);

        return back()->with('status', $wish->hidden ? 'Wish hidden: it is off the tree and its link no longer opens.' : 'Wish shown again.');
    }

    /** Permanently delete a wish (replies to it keep their own records). */
    public function destroy(Wish $wish)
    {
        $wish->delete();

        return back()->with('status', 'Wish deleted.');
    }

    public static function statusOf(Wish $w): string
    {
        return $w->hidden ? 'Hidden' : ($w->on_tree ? 'On the tree' : 'Private');
    }

    private function filters(Request $request): array
    {
        return array_filter($request->only(['q', 'status', 'type', 'from', 'to']), fn ($v) => $v !== null && $v !== '');
    }

    private function filtered(Request $request): Builder
    {
        $f = $this->filters($request);

        return Wish::query()
            ->when($f['q'] ?? null, function (Builder $q, $raw) {
                $term = '%'.trim($raw).'%';
                $q->where(fn (Builder $w) => $w->where('to_name', 'like', $term)->orWhere('from_name', 'like', $term)
                    ->orWhere('message', 'like', $term)->orWhere('code', trim($raw)));
            })
            ->when(($f['status'] ?? null) === 'tree', fn (Builder $q) => $q->where('hidden', false)->where('on_tree', true))
            ->when(($f['status'] ?? null) === 'private', fn (Builder $q) => $q->where('hidden', false)->where('on_tree', false))
            ->when(($f['status'] ?? null) === 'hidden', fn (Builder $q) => $q->where('hidden', true))
            ->when(($f['type'] ?? null) === 'original', fn (Builder $q) => $q->whereNull('reply_to_id'))
            ->when(($f['type'] ?? null) === 'reply', fn (Builder $q) => $q->whereNotNull('reply_to_id'))
            ->when($this->date($f['from'] ?? null), fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($this->date($f['to'] ?? null), fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d));
    }

    private function date(?string $v): ?string
    {
        return $v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
