<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductionOrder;
use App\Support\Plate;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Copies a day's orders from the ERP. The last good copy stays when the ERP does not answer. */
class OrderFeed
{
    /** Screens; rows of other tabs (our own warehouses) show only under "all". */
    public const TABS = ['city', 'agency', 'production', 'all'];

    private const COLUMNS = ['tab', 'section', 'code', 'town', 'carrier', 'plate', 'company', 'seller', 'picker', 'weight', 'pallets', 'parcels', 'proexo', 'timolo', 'document_no', 'note', 'route', 'address'];

    /** Do not ask the ERP again for this long. */
    private const FRESH_SECONDS = 60;

    public function __construct(private Erp $erp, private Settings $settings) {}

    public function enabled(): bool
    {
        return $this->erp->enabled();
    }

    /** Refresh if due. False when the ERP did not answer. */
    public function refresh(Carbon $day, bool $force = false): bool
    {
        if (! $this->enabled()) {
            return true;
        }
        $key = 'orders:'.$day->toDateString();
        if (! $force && ($state = Cache::get($key)) !== null) {
            return (bool) $state;
        }
        try {
            $this->import($day);
            Cache::put($key, 1, self::FRESH_SECONDS);

            return true;
        } catch (RuntimeException $e) {
            report($e);
            Cache::put($key, 0, self::FRESH_SECONDS);

            return false;
        }
    }

    /** @return int rows the ERP returned */
    public function import(Carbon $day): int
    {
        $date = $day->toDateString();
        $rows = $this->erp->select($this->erp->ordersQuery(), $this->erp->dayBounds($day));

        return $this->store($date, $rows);
    }

    /** Write one day's rows (column names as in docs/ERP.md), replacing what was there. */
    public function store(string $date, array $rows): int
    {
        DB::transaction(function () use ($date, $rows) {
            $seen = [];
            foreach (array_values($rows) as $i => $row) {
                $row = array_change_key_case((array) $row);
                $ref = mb_substr($this->erp->clean($row['ref'] ?? ''), 0, 80);
                if ($ref === '') {
                    throw new RuntimeException('Every ERP row needs a "ref" column that identifies it.');
                }
                $values = ['position' => $i + 1];
                foreach (self::COLUMNS as $column) {
                    $values[$column] = $this->erp->clean($row[$column] ?? '');
                }
                $values['tab'] = mb_strtolower($values['tab']);
                $values['plate'] = Plate::clean($values['plate']);
                $values['plate_key'] = Plate::key($values['plate']);
                $values['timolo'] = in_array($values['timolo'], ['', '0'], true) ? '' : '1';
                $values['proexo'] = in_array($values['proexo'], ['', '0'], true) ? '' : '1';
                // "44.700kg" as the ERP's decimals give it → "44.7kg".
                $values['weight'] = preg_replace('/(?:(\.\d*?[1-9])0+|\.0+)(?=\D*$)/', '$1', $values['weight']);
                $values['doc_today'] = (bool) (int) $this->erp->clean($row['doc_today'] ?? '');
                Order::updateOrCreate(['day' => $date, 'ref' => $ref], $values);
                $seen[] = $ref;
            }
            // Invoiced: production is over.
            ProductionOrder::open()->whereIn('ref', Order::where('day', $date)->where('timolo', '1')->pluck('ref'))->update(['done_at' => now()]);
            // Gone from the ERP: remove, unless a guard already recorded something on it.
            Order::where('day', $date)->whereNotIn('ref', $seen)->whereDoesntHave('visits')->delete();
        });

        return count($rows);
    }
}
