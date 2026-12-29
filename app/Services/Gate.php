<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Site;
use App\Models\User;
use App\Models\Visit;
use App\Support\Plate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What happens at a gate. The audit trail records who did what to which record number, never the
 * plate or a name.
 */
class Gate
{
    /**
     * Record a passage in ('in') or out ('out'). Completes the open record it answers, else starts
     * a new one.
     *
     * @param  array{kind?: string, plate?: ?string, name?: ?string, company?: ?string, reason?: ?string}  $data
     */
    public function pass(string $direction, Site $site, User $user, array $data, ?Order $order = null): Visit
    {
        $plate = Plate::clean($data['plate'] ?? $order?->plate);
        $key = Plate::key($plate);
        $kind = $order ? 'truck' : ($data['kind'] ?? 'truck');
        $name = trim((string) ($data['name'] ?? ''));

        if ($key === '' && ($kind !== 'visitor' || $name === '')) {
            throw ValidationException::withMessages(['plate' => __($kind === 'visitor' ? 'gate.errors.plate_or_name' : 'gate.errors.plate')]);
        }

        return DB::transaction(function () use ($direction, $site, $user, $data, $order, $plate, $key, $kind, $name) {
            [$at, $by, $other] = $direction === 'in' ? ['arrived_at', 'arrived_by_id', 'left_at'] : ['left_at', 'left_by_id', 'arrived_at'];

            if ($key !== '') {
                $same = Visit::valid()->where('plate_key', $key)->lockForUpdate();
                // A company car is one car wherever it shows up; others are matched at this gate.
                $company = (clone $same)->where('kind', 'company_car')->whereNull($at)->whereNotNull($other)->latest('id')->first();
                $open = $company ?? ($direction === 'out'
                    ? (clone $same)->where('site_id', $site->id)->whereNull('left_at')->whereNotNull('arrived_at')->latest('id')->first()
                    : null);
                if ($open) {
                    $open->update([$at => now(), $by => $user->id]);
                    Audit::log('gate.'.$direction, $open, ['site' => $site->key], $user);

                    return $open;
                }
                // Already recorded this way and not closed: a double tap, or somebody forgot the other half.
                $twice = (clone $same)->where('site_id', $site->id)->whereNotNull($at)->whereNull($other)
                    ->where($at, '>', now()->subHours($direction === 'in' ? 24 * 7 : 1))->exists();
                if ($twice) {
                    throw ValidationException::withMessages(['plate' => __('gate.errors.already_'.$direction, ['plate' => $plate])]);
                }
            }

            $visit = Visit::create([
                'site_id' => $site->id,
                'kind' => $kind,
                'plate' => $plate ?: null,
                'plate_key' => $key ?: null,
                'name' => $name ?: null,
                'company' => trim((string) ($data['company'] ?? $order?->company)) ?: null,
                'reason' => trim((string) ($data['reason'] ?? '')) ?: null,
                'order_id' => $order?->id,
                'order_code' => $order?->code ?: null,
                $at => now(),
                $by => $user->id,
            ]);
            Audit::log('gate.'.$direction, $visit, ['site' => $site->key], $user);

            return $visit;
        });
    }

    /** Close a record from the "on site" or "away" list. */
    public function close(Visit $visit, Site $site, User $user): void
    {
        abort_if($visit->cancelled_at || ($visit->arrived_at && $visit->left_at), 409);
        [$at, $by] = $visit->left_at ? ['arrived_at', 'arrived_by_id'] : ['left_at', 'left_by_id'];
        $visit->update([$at => now(), $by => $user->id]);
        Audit::log('gate.'.($at === 'left_at' ? 'out' : 'in'), $visit, ['site' => $site->key], $user);
    }

    /** A wrong entry is struck through, never removed or rewritten. */
    public function cancel(Visit $visit, User $user, string $reason): void
    {
        abort_if($visit->cancelled_at !== null, 409);
        $visit->update(['cancelled_at' => now(), 'cancelled_by_id' => $user->id, 'cancel_reason' => $reason]);
        Audit::log('gate.cancelled', $visit, [], $user);
    }
}
