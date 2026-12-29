<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderEdit;
use App\Models\ProductionOrder;
use App\Models\User;
use App\Support\Plate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** The day's loading list as people see it: the ERP's rows with what was typed over them. */
class LoadingList
{
    /** Warehouses first, then town deliveries, then carriers: the order of the "all notes" sheet. */
    private const GROUPS = ['depot' => 0, 'city' => 1, 'agency' => 2];

    /** @return Collection<int, Order> every row of the day, with carrier and plate as typed */
    public function day(Carbon $day): Collection
    {
        $orders = Order::with('visits')->where('day', $day->toDateString())->orderBy('position')->get();
        $edits = OrderEdit::whereIn('ref', $orders->pluck('ref'))->get()->keyBy('ref');

        return $orders->each(function (Order $o) use ($edits) {
            $edit = $edits->get($o->ref);
            $o->carrier = $edit?->carrier ?: $o->carrier;
            $o->plate = $edit?->plate ?: $o->plate;
            $o->plate_key = Plate::key($o->plate);
        });
    }

    /** The rows of one screen. Orders in production are off the town and agency lists. */
    public function tab(Collection $orders, string $tab): Collection
    {
        if ($tab === 'all') {
            // Everything with a delivery note of that day, grouped by where it goes.
            return $orders->where('doc_today', true)
                ->each(fn (Order $o) => $o->section = 'group_'.str_replace('note_', '', $o->tab))
                ->sortBy(fn (Order $o) => sprintf('%d %s', self::GROUPS[str_replace('note_', '', $o->tab)] ?? 3, $o->company))->values();
        }
        $inProduction = ProductionOrder::open()->pluck('ref')->flip();

        return $orders->where('tab', $tab)->reject(fn (Order $o) => $inProduction->has($o->ref) && $o->timolo === '')->values();
    }

    /** Save what a person typed; an empty value goes back to what the ERP says. */
    public function edit(Order $order, array $values, User $user): void
    {
        $edit = OrderEdit::firstOrNew(['ref' => $order->ref]);
        foreach (['carrier', 'plate'] as $field) {
            if (! array_key_exists($field, $values)) {
                continue;
            }
            $value = $field === 'plate' ? Plate::clean($values[$field]) : trim((string) $values[$field]);
            // Sent back unchanged from the ERP: nothing to remember.
            $edit->$field = $value === '' || ($value === $order->$field && ! $edit->$field) ? null : $value;
        }
        if ($edit->isDirty(['carrier', 'plate'])) {
            $edit->updated_by_id = $user->id;
            $edit->save();
            Audit::log('loading.edited', $order, ['order' => $order->ref, 'fields' => array_keys($edit->getChanges() ?: $values)], $user);
        }
    }

    /** @param Collection<int, Order> $orders */
    public function toProduction(Collection $orders, User $user): int
    {
        $added = 0;
        foreach ($orders as $order) {
            if (ProductionOrder::open()->where('ref', $order->ref)->exists()) {
                continue;
            }
            ProductionOrder::create(['ref' => $order->ref, 'code' => $order->code, 'company' => $order->company,
                'weight' => $order->weight, 'ordered_on' => $order->day, 'added_by_id' => $user->id]);
            Audit::log('production.added', $order, ['order' => $order->ref], $user);
            $added++;
        }

        return $added;
    }
}
