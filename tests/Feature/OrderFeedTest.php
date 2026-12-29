<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\Erp;
use App\Services\OrderFeed;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderFeedTest extends TestCase
{
    private string $db;

    private string $yaml;

    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
        $this->db = tempnam(sys_get_temp_dir(), 'erp');
        $this->yaml = tempnam(sys_get_temp_dir(), 'erpq');
        config(['erp.enabled' => true, 'erp.driver' => 'sqlite', 'erp.database' => $this->db, 'erp.mapping_file' => $this->yaml,
            'database.connections.fake' => ['driver' => 'sqlite', 'database' => $this->db, 'prefix' => '']]);
        DB::connection('fake')->statement('create table o (id text, code text, plate text, day text)');
        file_put_contents($this->yaml, "orders: |\n  SELECT id AS ref, code, plate FROM o WHERE day BETWEEN :from AND :to ORDER BY code\n");
    }

    protected function tearDown(): void
    {
        DB::purge('fake');
        @unlink($this->db);
        @unlink($this->yaml);
        parent::tearDown();
    }

    public function test_the_day_is_copied_and_kept_when_the_erp_stops_answering(): void
    {
        $day = today_local();
        DB::connection('fake')->table('o')->insert([
            ['id' => '1', 'code' => 'A', 'plate' => 'abc 1', 'day' => $day->toDateString().' 10:00:00'],
            ['id' => '2', 'code' => 'B', 'plate' => '', 'day' => '2000-01-01 10:00:00'],
        ]);

        $this->assertTrue(app(OrderFeed::class)->refresh($day, true));
        $this->assertSame(['ABC 1'], Order::pluck('plate')->all());

        file_put_contents($this->yaml, "orders: |\n  SELECT id AS ref FROM missing WHERE d BETWEEN :from AND :to\n");
        $this->assertFalse(app(OrderFeed::class)->refresh($day, true));
        $this->assertSame(1, Order::count());
    }

    public function test_weights_lose_their_trailing_zeros(): void
    {
        app(OrderFeed::class)->store('2027-01-15', [['ref' => 'a', 'weight' => '44.700kg'], ['ref' => 'b', 'weight' => '150.000kg'], ['ref' => 'c', 'weight' => '100kg']]);

        $this->assertSame(['44.7kg', '150kg', '100kg'], Order::orderBy('ref')->pluck('weight')->all());
    }

    public function test_only_a_single_day_filtered_select_is_accepted(): void
    {
        $erp = app(Erp::class);
        $this->assertNull($erp->queryProblem('SELECT 1 AS ref WHERE 1 BETWEEN :from AND :to'));
        foreach (['DELETE FROM o', 'SELECT * FROM o', 'SELECT 1 WHERE 1 BETWEEN :from AND :to; DROP TABLE o'] as $bad) {
            $this->assertNotNull($erp->queryProblem($bad), $bad);
        }
    }
}
