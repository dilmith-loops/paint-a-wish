<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $leads = $this->filtered($request)->with('wish')->latest()->paginate(25)->withQueryString();

        return view('admin.leads.index', ['leads' => $leads, 'filters' => $request->only(['q', 'status', 'interest', 'from', 'to'])]);
    }

    public function show(Lead $lead)
    {
        return view('admin.leads.show', ['lead' => $lead->load('wish')]);
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('wishes.lead_statuses')))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $lead->update($data);

        return back()->with('status', 'Lead updated.');
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();

        return redirect()->route('admin.leads.index')->with('status', 'Lead deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->latest();
        $name = 'paint-a-wish-leads-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Sinhala/Tamil correctly
            fputcsv($out, ['ID', 'Date', 'Name', 'Phone', 'Email', 'City', 'Interest', 'Status', 'Source', 'Wish', 'Notes', 'UTM source', 'UTM medium', 'UTM campaign', 'Consented at']);
            $query->with('wish')->chunk(500, function ($leads) use ($out) {
                foreach ($leads as $l) {
                    fputcsv($out, [
                        // Phone is saved by the server as +94 and 9 digits, so it is safe as is; text typed by visitors
                        // or taken from the link is made formula-safe.
                        $l->id, $l->created_at->format('Y-m-d H:i'), self::cell($l->name), $l->phone, self::cell($l->email), self::cell($l->city),
                        $l->interestLabel(), $l->statusLabel(), $l->source, $l->wish?->url(), self::cell($l->notes),
                        self::cell($l->utm_source), self::cell($l->utm_medium), self::cell($l->utm_campaign), $l->consented_at?->format('Y-m-d H:i'),
                    ]);
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request): Builder
    {
        return Lead::query()
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $raw = trim($request->input('q'));
                $term = '%'.$raw.'%';
                // A number typed as 077 123 4567, 94771234567 or +94 77… finds the lead saved as +94771234567.
                $phone = Lead::normalisePhone($raw);
                $digits = preg_replace('/\D+/', '', $raw);
                $q->where(fn (Builder $w) => $w->where('name', 'like', $term)->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('city', 'like', $term)
                    ->when($phone, fn ($w) => $w->orWhere('phone', $phone))
                    ->when(strlen($digits) >= 4, fn ($w) => $w->orWhere('phone', 'like', '%'.ltrim($digits, '0').'%')));
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->input('status')))
            ->when($request->filled('interest'), fn (Builder $q) => $q->where('interest', $request->input('interest')))
            ->when($request->filled('from'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->input('to')));
    }

    /** Excel and Sheets run a cell that starts with = + - @ (or a tab/return) as a formula. A leading ' keeps it text. */
    public static function cell(?string $v): ?string
    {
        return $v !== null && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'".$v : $v;
    }
}
