<?php

namespace Tests\Feature;

use App\Models\OrderEdit;
use App\Models\ProductionOrder;
use Tests\TestCase;

class ImportTest extends TestCase
{
    private array $files = [];

    protected function tearDown(): void
    {
        array_map('unlink', $this->files);
        parent::tearDown();
    }

    private function csv(string $content): string
    {
        $this->files[] = $file = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($file, $content);

        return $file;
    }

    public function test_what_was_typed_in_the_old_screen_comes_over_once(): void
    {
        $this->installDemo();
        $this->artisan('demo:orders');
        // One export with a header row and one without, as phpMyAdmin may give either.
        $info = $this->csv("\"id\",\"par_code\",\"transporter\",\"transporter_plate\"\n\"1\",\"demo-1\",\"Old Carrier\",\"abc 1\"\n\"2\",\"gone\",\"X\",\"Y\"\n");
        $production = $this->csv("\"5\",\"demo-1\",\"1\"\n\"6\",\"demo-3\",\"0\"\n\"7\",\"gone\",\"1\"\n");

        $this->artisan('legacy:import', ['order_info' => $info, 'production' => $production])->assertSuccessful();
        $this->artisan('legacy:import', ['order_info' => $info, 'production' => $production])->assertSuccessful();

        $this->assertSame(['demo-1' => 'ABC 1'], OrderEdit::pluck('plate', 'ref')->all());
        $this->assertSame(['demo-1'], ProductionOrder::pluck('ref')->all());
    }

    public function test_the_first_administrator(): void
    {
        $this->artisan('user:admin', ['email' => 'First@Example.test', 'name' => 'First Admin'])->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'first@example.test', 'role' => 'admin']);
    }
}
