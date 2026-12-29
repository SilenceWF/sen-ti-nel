<?php

namespace App\Console\Commands;

use App\Services\Erp;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use RuntimeException;

class ErpTest extends Command
{
    protected $signature = 'erp:test {date? : Day as YYYY-MM-DD, today if left out}';

    protected $description = 'Run the orders query for one day and report what comes back (nothing is saved)';

    public function handle(Erp $erp): int
    {
        if (! $erp->enabled()) {
            $this->error('Not set up: ERP_ENABLED=true, the ERP_* values in .env and storage/app/erp.yaml (docs/ERP.md).');

            return self::FAILURE;
        }
        $date = Carbon::parse($this->argument('date') ?? today_local())->toDateString();
        try {
            $rows = $erp->select($erp->ordersQuery(), ['from' => $date.' 00:00:00', 'to' => $date.' 23:59:59'], true);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info(count($rows)." row(s) for {$date}.");
        if ($rows) {
            $columns = array_keys(array_change_key_case((array) $rows[0]));
            $this->line('Columns: '.implode(', ', $columns));
            if (! in_array('ref', $columns, true)) {
                $this->warn('There is no "ref" column; the gate screen needs one.');
            }
        }

        return self::SUCCESS;
    }
}
