<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Site;
use App\Models\Visit;
use App\Services\Gate;
use App\Services\OrderFeed;
use App\Support\Plate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The guard's screen: one plate box, today's loadings, and who is on site. */
class GateController extends Controller
{
    public function home()
    {
        return redirect()->route(auth()->user()->worksAtGate() ? 'gate' : 'onsite');
    }

    public function show(Request $request, OrderFeed $feed)
    {
        $site = $this->site($request);
        if (! $site) {
            return view('gate.no-site');
        }
        $day = today_local();
        $feedOk = $feed->refresh($day);
        $orders = Order::with('visits')->where('day', $day->toDateString())->orderBy('position')->get();

        $tab = (string) $request->query('tab', 'all');
        $plate = Plate::clean((string) $request->query('plate'));
        $key = Plate::key($plate);

        return view('gate.show', [
            'site' => $site,
            'sites' => $request->user()->site_id ? collect([$site]) : Site::active()->get(),
            'feedOn' => $feed->enabled(),
            'feedOk' => $feedOk,
            'tab' => $tab,
            'tabs' => array_merge(OrderFeed::TABS, ['all']),
            'orders' => $tab === 'all' ? $orders : $orders->where('tab', $tab),
            'plate' => $plate,
            'matches' => $key === '' ? collect() : $orders->where('plate_key', $key),
            'open' => $key === '' ? collect() : Visit::valid()->with('site')->where('plate_key', $key)
                ->where(fn ($q) => $q->whereNull('left_at')->orWhereNull('arrived_at'))->latest('id')->limit(3)->get(),
            'onSite' => Visit::onSite()->where('site_id', $site->id)->latest('arrived_at')->get(),
            'away' => Visit::away()->latest('left_at')->get(),
            'recent' => Visit::where('site_id', $site->id)->where('updated_at', '>=', $day->copy()->utc())->latest('updated_at')->limit(15)->get(),
        ]);
    }

    public function record(Request $request, Gate $gate)
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(['in', 'out'])],
            'kind' => ['nullable', Rule::in(Visit::KINDS)],
            'plate' => 'nullable|string|max:40',
            'name' => 'nullable|string|max:120',
            'company' => 'nullable|string|max:160',
            'reason' => 'nullable|string|max:500',
            'order_id' => 'nullable|integer|exists:orders,id',
        ]);
        $order = isset($data['order_id']) ? Order::find($data['order_id']) : null;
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
        if ($id = $request->user()->site_id) {
            return Site::find($id);
        }
        if ($request->filled('site') && ($site = Site::active()->find($request->input('site')))) {
            $request->session()->put('gate_site', $site->id);

            return $site;
        }

        return Site::active()->find($request->session()->get('gate_site')) ?? Site::active()->first();
    }

    private function back(Request $request)
    {
        return redirect()->route('gate', array_filter(['tab' => $request->input('tab')]));
    }
}
