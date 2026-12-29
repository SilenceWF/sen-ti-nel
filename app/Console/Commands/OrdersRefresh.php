<?php

namespace App\Console\Commands;

use App\Services\OrderFeed;
use Illuminate\Console\Command;

/** Keeps today's copy current, so the gate screen never waits for the ERP. */
class OrdersRefresh extends Command
{
    protected $signature = 'orders:refresh';

    protected $description = 'Refresh today\'s orders from the ERP';

    public function handle(OrderFeed $feed): int
    {
        return $feed->refresh(today_local(), true) === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}
