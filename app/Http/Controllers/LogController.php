<?php

namespace App\Http\Controllers;

use App\Exports\Table;
use App\Models\Site;
use App\Models\Visit;
use App\Services\Audit;
use App\Support\Plate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Reading the record: who is on site now, and everything that passed. */
class LogController extends Controller
{
    /** Longest list put into one export. */
    private const LIMIT = 5000;

    public function onSite(Request $request)
    {
        $user = $request->user();
        $sites = $user->seesAllSites() ? Site::active()->get() : collect([Site::workedBy($user, $request)])->filter();
        $visits = Visit::onSite()->whereIn('site_id', $sites->pluck('id'))->orderBy('arrived_at')->get()->groupBy('site_id');

        return view('log.onsite', [
            'sites' => $sites,
            'visits' => $visits,
            'away' => Visit::away()->with('site')->orderBy('left_at')->get(),
        ]);
    }

    public function index(Request $request)
    {
        [$query, $filters] = $this->filtered($request);

        return view('log.index', [
            'visits' => $query->paginate(50)->withQueryString(),
            'filters' => $filters,
            'sites' => $request->user()->seesAllSites() ? Site::orderBy('name')->get() : collect(),
        ]);
    }

    public function export(Request $request, string $format)
    {
        [$query, $filters] = $this->filtered($request);
        $visits = $query->limit(self::LIMIT)->get();
        Audit::log('log.exported', null, ['format' => $format, 'from' => $filters['from'], 'to' => $filters['to'], 'rows' => $visits->count()]);

        $headers = array_map(fn ($k) => __('gate.fields.'.$k), ['site', 'kind', 'plate', 'name', 'company', 'order', 'reason', 'arrived', 'left', 'arrived_by', 'left_by', 'cancelled']);
        $rows = $visits->map(fn (Visit $v) => array_map($this->cell(...), [
            $v->site->name, __('gate.kinds.'.$v->kind), $v->plate, $v->name, $v->company, $v->order_code, $v->reason,
            $v->arrived_at ? local_dt($v->arrived_at) : '', $v->left_at ? local_dt($v->left_at) : '',
            $v->arrivedBy?->name, $v->leftBy?->name, $v->cancel_reason,
        ]))->all();
        $name = 'gate-log-'.$filters['from'].'-'.$filters['to'];

        if ($format === 'pdf') {
            return Pdf::loadView('pdf.log', compact('headers', 'rows', 'filters'))->setPaper('a4', 'landscape')->download($name.'.pdf');
        }

        return (new Table(__('gate.log.title')))->sheet(__('gate.log.title'), $headers, $rows)->download($name.'.xlsx');
    }

    /** Text that a spreadsheet would run as a formula is kept as text. */
    private function cell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /** @return array{Builder, array} */
    private function filtered(Request $request): array
    {
        $v = $request->validate([
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
            'site' => 'nullable|integer', 'kind' => 'nullable|string', 'q' => 'nullable|string|max:80',
        ]);
        $user = $request->user();
        $today = today_local()->toDateString();
        $filters = [
            'from' => $v['from'] ?? $today, 'to' => $v['to'] ?? $today,
            'site' => $user->seesAllSites() ? ($v['site'] ?? null) : Site::workedBy($user, $request)?->id,
            'kind' => $v['kind'] ?? null, 'q' => trim((string) ($v['q'] ?? '')),
        ];
        $zone = setting('timezone', 'Europe/Athens');
        $from = Carbon::parse($filters['from'], $zone)->startOfDay()->utc();
        $to = Carbon::parse($filters['to'], $zone)->endOfDay()->utc();

        $query = Visit::with('site', 'arrivedBy', 'leftBy')
            ->where(fn ($q) => $q->whereBetween('arrived_at', [$from, $to])->orWhereBetween('left_at', [$from, $to]))
            // A guard reads one gate; with none at all, nothing rather than everything.
            ->when(! $user->seesAllSites() || $filters['site'], fn ($q) => $q->where('site_id', $filters['site'] ?? 0))
            ->when($filters['kind'], fn ($q, $kind) => $q->where('kind', $kind))
            ->when($filters['q'] !== '', fn ($q) => $q->where(function ($q) use ($filters) {
                $key = Plate::key($filters['q']);
                $like = '%'.$filters['q'].'%';
                $q->where('company', 'like', $like)->orWhere('name', 'like', $like)->orWhere('order_code', 'like', $like);
                if ($key !== '') {
                    $q->orWhere('plate_key', 'like', '%'.$key.'%');
                }
            }))
            ->orderByDesc('id');

        return [$query, $filters];
    }
}
