<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderEdit;
use App\Models\ProductionOrder;
use App\Services\Audit;
use App\Support\Plate;
use Illuminate\Console\Command;

/**
 * Brings over what people typed into the old loading screen, from CSV exports of its two tables.
 * Only for orders already copied from the ERP (run orders:import first). Safe to run again: what
 * somebody has since changed here is left alone.
 */
class LegacyImport extends Command
{
    protected $signature = 'legacy:import {order_info : CSV of order_info_table} {production? : CSV of production_table}';

    protected $description = 'Import carriers, plates and the production list of the old loading screen';

    public function handle(): int
    {
        $files = array_filter([$this->argument('order_info'), $this->argument('production')]);
        foreach ($files as $file) {
            if (! is_readable($file)) {
                $this->error("Cannot read {$file}");

                return self::FAILURE;
            }
        }
        // The newest copy of each order.
        $orders = Order::orderBy('day')->get()->keyBy('ref');
        if ($orders->isEmpty()) {
            $this->error('No orders yet: run orders:import first.');

            return self::FAILURE;
        }

        $edits = 0;
        foreach ($this->rows($this->argument('order_info'), ['id', 'par_code', 'transporter', 'transporter_plate']) as $row) {
            $ref = $row['par_code'] ?? '';
            if (! $orders->has($ref)) {
                continue;
            }
            $carrier = mb_substr($row['transporter'] ?? '', 0, 255);
            $plate = Plate::clean($row['transporter_plate'] ?? '');
            $edit = OrderEdit::firstOrNew(['ref' => $ref]);
            if ($edit->updated_by_id || ($carrier === '' && $plate === '')) {
                continue;
            }
            $edit->fill(['carrier' => $carrier ?: null, 'plate' => $plate ?: null])->save();
            $edits++;
        }

        $production = 0;
        $missing = 0;
        if ($file = $this->argument('production')) {
            foreach ($this->rows($file, ['id', 'par_code', 'status']) as $row) {
                if (($row['status'] ?? '') !== '1') {
                    continue;
                }
                $order = $orders->get($row['par_code'] ?? '');
                if (! $order) {
                    $missing++;
                } elseif ($order->timolo === '' && ! ProductionOrder::where('ref', $order->ref)->exists()) {
                    ProductionOrder::create(['ref' => $order->ref, 'code' => $order->code, 'company' => $order->company,
                        'weight' => $order->weight, 'ordered_on' => $order->day]);
                    $production++;
                }
            }
        }

        Audit::log('legacy.imported', null, ['edits' => $edits, 'production' => $production]);
        $this->info("Carriers and plates for {$edits} orders, {$production} orders in production.");
        if ($missing) {
            $this->line("{$missing} production rows are for orders outside the days fetched (run orders:import from an earlier date to include them).");
        }

        return self::SUCCESS;
    }

    /** Rows by column name; an export without a header row is read in the table's own column order. */
    private function rows(string $file, array $columns): iterable
    {
        $handle = fopen($file, 'r');
        $first = (string) fgets($handle);
        rewind($handle);
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = null;
        while (($cells = fgetcsv($handle, null, $separator, '"', '\\')) !== false) {
            $cells = array_map(function ($v) {
                $v = trim((string) $v, " \t\r\n\u{FEFF}");
                if (! mb_check_encoding($v, 'UTF-8')) {
                    $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1253');
                }

                return $v === 'NULL' ? '' : $v;
            }, $cells);
            if ($header === null) {
                $header = in_array('par_code', $cells, true) ? $cells : $columns;
                if ($header === $cells) {
                    continue;
                }
            }
            if (count($cells) === count($header)) {
                yield array_combine($header, $cells);
            }
        }
        fclose($handle);
    }
}
