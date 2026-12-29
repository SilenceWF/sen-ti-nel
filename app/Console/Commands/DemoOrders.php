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
            ['city', '', 'EAST', 'Attica', 'Own fleet', 'ABX-1204', 'Blue Market', '850kg', 1, 0, 1],
            ['city', 'open', 'WEST', 'Attica', 'Own fleet', '', 'Corner Stores', '420kg', 1, 1, 0],
            ['agency', '', '', 'Volos', 'Aegean Freight', 'BEK-7731', 'Pelion Foods', '2300kg', 4, 0, 1],
            ['agency', 'earlier', '', 'Kavala', 'North Cargo', 'HKM-4410', 'North Nuts', '5600kg', 10, 1, 1],
            ['agency', 'open', '', 'Patra', 'West Lines', '', 'Harbour Deli', '1180kg', 2, 0, 0],
            ['depot', '', '', 'Serres', 'Customer truck', '', 'Valley Wholesale', '900kg', 2, 0, 1],
        ] as $i => [$tab, $section, $route, $town, $carrier, $plate, $company, $weight, $pallets, $proexo, $invoiced]) {
            $rows[] = ['ref' => 'demo-'.$i, 'tab' => $tab, 'section' => $section, 'code' => 'DEMO-'.(1001 + $i), 'route' => $route,
                'town' => $town, 'address' => $i + 1 .' Example Street, '.$town, 'carrier' => $carrier, 'plate' => $plate, 'company' => $company,
                'seller' => 'Demo Seller', 'weight' => $weight, 'pallets' => $pallets, 'proexo' => $proexo, 'timolo' => $invoiced,
                'doc_today' => $invoiced, 'document_no' => $invoiced ? 'DN-'.(5000 + $i) : '', 'note' => $i === 2 ? 'Call before loading' : ''];
        }
        $this->info($feed->store(today_local()->toDateString(), $rows).' demo orders added.');

        return self::SUCCESS;
    }
}
