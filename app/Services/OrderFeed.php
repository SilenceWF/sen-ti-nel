<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Plate;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Copies a day's orders from the ERP. The last good copy stays when the ERP does not answer. */
class OrderFeed
{
    public const TABS = ['city', 'agency', 'production'];

    private const COLUMNS = ['tab', 'section', 'code', 'town', 'carrier', 'plate', 'company', 'seller', 'picker', 'weight', 'pallets', 'parcels', 'proexo', 'timolo', 'document_no', 'note'];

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
        $rows = $this->erp->select($this->erp->ordersQuery(), ['from' => $date.' 00:00:00', 'to' => $date.' 23:59:59']);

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
                Order::updateOrCreate(['day' => $date, 'ref' => $ref], $values);
                $seen[] = $ref;
            }
            // Gone from the ERP: remove, unless a guard already recorded something on it.
            Order::where('day', $date)->whereNotIn('ref', $seen)->whereDoesntHave('visits')->delete();
        });

        return count($rows);
    }
}
