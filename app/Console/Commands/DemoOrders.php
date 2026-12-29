<?php

namespace App\Console\Commands;

use App\Services\OrderFeed;
use Illuminate\Console\Command;

class DemoOrders extends Command
{
    protected $signature = 'demo:orders';

    protected $description = 'Put fictional orders on today\'s list (demo pack only)';

    public function handle(OrderFeed $feed): int
    {
        if (setting('pack.slug') !== 'demo' || $feed->enabled()) {
            $this->error('Only for the demo pack, with no ERP connected.');

            return self::FAILURE;
        }
        $rows = [];
        foreach ([
            ['city', 'Attica North', 'Fast Haul', 'ABX-1204', 'Blue Market', '850', '1', ''],
            ['city', 'Attica West', 'Fast Haul', '', 'Corner Stores', '420', '1', '1'],
            ['agency', 'Volos', 'Aegean Freight', 'BEK-7731', 'Pelion Foods', '2300', '4', ''],
            ['agency', 'Patra', 'West Lines', '', 'Harbour Deli', '1180', '2', ''],
            ['production', 'Kavala', 'Own truck', 'HKM-4410', 'North Nuts', '5600', '10', '1'],
        ] as $i => [$tab, $town, $carrier, $plate, $company, $weight, $pallets, $proexo]) {
            $rows[] = ['ref' => 'demo-'.$i, 'tab' => $tab, 'code' => 'DEMO-'.(1001 + $i), 'town' => $town, 'carrier' => $carrier,
                'plate' => $plate, 'company' => $company, 'seller' => 'Demo Seller', 'weight' => $weight, 'pallets' => $pallets,
                'proexo' => $proexo, 'document_no' => (string) (5000 + $i), 'note' => $i === 2 ? 'Call before loading' : ''];
        }
        $this->info($feed->store(today_local()->toDateString(), $rows).' demo orders added.');

        return self::SUCCESS;
    }
}
