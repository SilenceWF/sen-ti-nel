<?php

namespace App\Console\Commands;

use App\Services\OrderFeed;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use RuntimeException;

/** Fetches a span of days from the ERP, so they are there before anyone opens them. Safe to run again. */
class OrdersImport extends Command
{
    protected $signature = 'orders:import {from? : YYYY-MM-DD, the first of this month if left out} {to? : YYYY-MM-DD, today if left out}';

    protected $description = 'Copy the orders of a span of days from the ERP';

    public function handle(OrderFeed $feed): int
    {
        if (! $feed->enabled()) {
            $this->error('Connect the ERP first (docs/ERP.md).');

            return self::FAILURE;
        }
        $day = Carbon::parse($this->argument('from') ?? today_local()->startOfMonth()->toDateString());
        $to = Carbon::parse($this->argument('to') ?? today_local()->toDateString());
        for (; $day->lte($to); $day->addDay()) {
            try {
                $this->line($day->toDateString().': '.$feed->import($day).' rows');
            } catch (RuntimeException $e) {
                report($e);
                $this->error($day->toDateString().': the ERP did not answer. Nothing later was fetched.');

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
