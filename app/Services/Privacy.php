<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderEdit;
use App\Models\ProductionOrder;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

/**
 * Retention periods (changeable in the pack, "retention:") and what enforces them. The company's
 * DPO decides the periods; these are only starting points.
 */
class Privacy
{
    public const DEFAULTS = [
        'visit_months' => 12,        // gate entries: then plate, name, company and reason are erased
        'notification_days' => 90,
    ];

    public function periods(): array
    {
        return array_merge(self::DEFAULTS, array_intersect_key((array) setting('retention', []), self::DEFAULTS));
    }

    public function prune(): array
    {
        $p = $this->periods();
        $before = now()->subMonths($p['visit_months']);
        $counts = [
            'notifications' => DB::table('notifications')->where('created_at', '<', now()->subDays($p['notification_days']))->delete(),
            // That something passed, when and where stays; who it was is forgotten.
            'visits' => Visit::whereNull('anonymised_at')->where('created_at', '<', $before)->update([
                'plate' => null, 'plate_key' => null, 'name' => null, 'company' => null, 'reason' => null,
                'order_code' => null, 'order_id' => null, 'cancel_reason' => null, 'anonymised_at' => now(),
            ]),
            'orders' => Order::where('day', '<', $before->toDateString())->delete(),
            'order_edits' => OrderEdit::where('updated_at', '<', $before)->delete(),
            'production' => ProductionOrder::where('done_at', '<', $before)->delete(),
        ];
        if (array_sum($counts)) {
            Audit::log('privacy.pruned', null, $counts);
        }

        return $counts;
    }

    /** Everything about one account, for /me/data (GDPR articles 15 and 20). */
    public function export(User $user): array
    {
        $mine = fn (string $column) => Visit::where($column, $user->id)->orderBy('id')->get(['id', 'site_id', 'arrived_at', 'left_at'])->toArray();

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => $user->only(['name', 'email', 'job_title', 'role', 'locale', 'theme', 'is_active', 'created_at', 'last_login_at']),
            'site' => $user->site?->name,
            'departments' => $user->departments()->get()->map(fn ($d) => ['name' => $d->label(), 'manager' => (bool) $d->pivot->is_lead])->all(),
            'arrivals_i_recorded' => $mine('arrived_by_id'),
            'departures_i_recorded' => $mine('left_by_id'),
        ];
    }
}
