<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductionOrder;
use App\Models\Site;
use App\Models\Visit;
use App\Services\Audit;
use App\Services\Gate;
use App\Services\LoadingList;
use App\Services\OrderFeed;
use App\Support\Plate;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** The gate and loading screen: one plate box, the day's loadings, and who is on site. */
class GateController extends Controller
{
    public function home()
    {
        return redirect()->route(auth()->user()->editsLoadings() ? 'gate' : 'onsite');
    }

    public function show(Request $request, OrderFeed $feed, LoadingList $list)
    {
        $site = $this->site($request);
        if (! $site) {
            return view('gate.no-site');
        }
        $today = today_local();
        $day = $this->day($request);
        // The page shows the copy at once; the browser then asks for a fresh one (see refresh()).
        $all = $list->day($day);

        $tab = (string) $request->query('tab', 'city');
        $tab = in_array($tab, OrderFeed::TABS, true) ? $tab : 'city';
        $orders = $list->tab($all, $tab);
        $routes = $tab === 'city' ? $orders->pluck('route')->filter()->unique()->sort()->values() : collect();
        $route = (string) $request->query('route');
        if ($tab === 'city' && $route !== '') {
            $orders = $orders->where('route', $route === '-' ? '' : $route)->values();
        }
        $plate = Plate::clean((string) $request->query('plate'));
        $key = Plate::key($plate);
        $user = $request->user();

        return view('gate.show', [
            'site' => $site,
            'sites' => $user->site_id ? collect([$site]) : Site::active()->get(),
            'canGate' => $user->worksAtGate(),
            'canEdit' => $user->editsLoadings(),
            'day' => $day,
            'isToday' => $day->isSameDay($today),
            'feedOn' => $feed->enabled(),
            'feedFailed' => $feed->failed($day),
            'feedDue' => $feed->due($day),
            'copiedAt' => $feed->copiedAt($day),
            'tab' => $tab,
            'tabs' => OrderFeed::TABS,
            'orders' => $orders,
            'routes' => $routes,
            'route' => $route,
            'production' => $tab === 'production' ? ProductionOrder::open()->orderBy('ordered_on')->get() : collect(),
            'plate' => $plate,
            'matches' => $key === '' ? collect() : $all->where('plate_key', $key),
            'open' => $key === '' ? collect() : Visit::valid()->with('site')->where('plate_key', $key)
                ->where(fn ($q) => $q->whereNull('left_at')->orWhereNull('arrived_at'))->latest('id')->limit(3)->get(),
            'onSite' => Visit::onSite()->where('site_id', $site->id)->latest('arrived_at')->get(),
            'away' => Visit::away()->latest('left_at')->get(),
            'recent' => Visit::where('site_id', $site->id)->where('updated_at', '>=', $today->copy()->utc())->latest('updated_at')->limit(15)->get(),
        ]);
    }

    public function refresh(Request $request, OrderFeed $feed)
    {
        return response()->json(['state' => $feed->refresh($this->day($request))]);
    }

    private function day(Request $request): Carbon
    {
        $today = today_local();
        $asked = (string) $request->input('date');

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked) ? Carbon::parse($asked, $today->timezone)->startOfDay() : $today;
    }

    /** Carrier and plate typed on a row. */
    public function edit(Request $request, Order $order, LoadingList $list)
    {
        $data = $request->validate(['carrier' => 'sometimes|nullable|string|max:120', 'plate' => 'sometimes|nullable|string|max:40']);
        $list->edit($order, $data, $request->user());

        return $this->back($request)->with('status', __('ui.saved'));
    }

    public function production(Request $request, LoadingList $list)
    {
        $data = $request->validate(['orders' => 'required|array|max:500', 'orders.*' => 'integer']);
        $n = $list->toProduction(Order::whereIn('id', $data['orders'])->get(), $request->user());

        return $this->back($request)->with('status', trans_choice('gate.done.production', $n, ['n' => $n]));
    }

    public function productionDone(Request $request, ProductionOrder $productionOrder)
    {
        $productionOrder->update(['done_at' => now()]);
        Audit::log('production.removed', $productionOrder, ['order' => $productionOrder->ref]);

        return $this->back($request)->with('status', __('ui.saved'));
    }

    public function record(Request $request, Gate $gate, LoadingList $list)
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(['in', 'out'])],
            'kind' => ['nullable', Rule::in(Visit::KINDS)],
            'plate' => 'nullable|string|max:40',
            'name' => 'nullable|string|max:120',
            'company' => 'nullable|string|max:160',
            'reason' => 'nullable|string|max:500',
            'order_id' => 'nullable|integer|exists:orders,id',
            'carrier' => 'sometimes|nullable|string|max:120',
        ]);
        $order = isset($data['order_id']) ? Order::find($data['order_id']) : null;
        if ($order) {
            // Keep what was typed on the row along with the arrival.
            $list->edit($order, array_intersect_key($data, ['carrier' => true] + (filled($data['plate'] ?? null) ? ['plate' => true] : [])), $request->user());
        }
        $visit = $gate->pass($data['direction'], $this->site($request) ?? abort(403), $request->user(), $data, $order);

        return $this->back($request)->with('status', __('gate.done.'.$data['direction'], ['what' => $visit->plate ?: $visit->name]));
    }

    public function close(Request $request, Visit $visit, Gate $gate)
    {
        $site = $this->site($request) ?? abort(403);
        abort_unless($visit->site_id === $site->id || $visit->kind === 'company_car', 403);
        $gate->close($visit, $site, $request->user());

        return $this->back($request)->with('status', __('gate.done.'.($visit->left_at >= $visit->arrived_at ? 'out' : 'in'), ['what' => $visit->plate ?: $visit->name]));
    }

    /** Guards strike through their own site's entries of the same day; the admin any. */
    public function cancel(Request $request, Visit $visit, Gate $gate)
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort_unless($visit->site_id === $this->site($request)?->id && $visit->created_at >= today_local()->utc(), 403);
        }
        $data = $request->validate(['cancel_reason' => 'required|string|max:200']);
        $gate->cancel($visit, $user, $data['cancel_reason']);

        return $this->back($request)->with('status', __('gate.done.cancelled'));
    }

    /** A guard tied to a site has that one; others choose, and the choice is remembered. */
    private function site(Request $request): ?Site
    {
        $user = $request->user();
        if (! $user->site_id && $request->filled('site') && Site::active()->whereKey($request->input('site'))->exists()) {
            $request->session()->put('gate_site', (int) $request->input('site'));
        }

        return Site::workedBy($user, $request);
    }

    private function back(Request $request)
    {
        return redirect()->route('gate', array_filter($request->only(['tab', 'date', 'route'])));
    }
}
