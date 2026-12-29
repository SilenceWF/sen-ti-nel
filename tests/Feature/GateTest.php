<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ProductionOrder;
use App\Models\Visit;
use App\Services\Audit;
use App\Services\OrderFeed;
use App\Support\Plate;
use Tests\TestCase;

class GateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
        $this->person('guard')->update(['site_id' => $this->site('north')->id]);
    }

    private function record(array $data, string $who = 'guard')
    {
        return $this->actingAs($this->person($who))->from('/gate')->post('/gate', $data + ['direction' => 'in', 'kind' => 'truck']);
    }

    public function test_greek_and_latin_letters_are_one_plate(): void
    {
        $this->assertSame(Plate::key('nhk-1234'), Plate::key('ΝΗΚ 1234'));
        $this->assertNotSame(Plate::key('NHK 1234'), Plate::key('NHK 1235'));
    }

    public function test_a_truck_comes_in_and_leaves(): void
    {
        $this->record(['plate' => 'νηκ 1234'])->assertSessionHasNoErrors();
        $this->record(['plate' => 'NHK1234'])->assertSessionHasErrors('plate');
        $this->record(['plate' => 'NHK1234', 'direction' => 'out'])->assertSessionHasNoErrors();

        $visit = Visit::sole();
        $this->assertNotNull($visit->arrived_at);
        $this->assertNotNull($visit->left_at);
        $this->assertNull(Audit::firstBrokenLink());
        $this->assertStringNotContainsString('1234', AuditLog::all()->toJson());
    }

    public function test_a_company_car_leaves_first_and_comes_back_at_another_gate(): void
    {
        $this->record(['plate' => 'ABC-1000', 'kind' => 'company_car', 'direction' => 'out']);
        $this->assertSame(1, Visit::away()->count());

        $this->person('guard')->update(['site_id' => $this->site('south')->id]);
        $this->record(['plate' => 'ABC1000', 'kind' => 'truck']);

        $this->assertSame(1, Visit::count());
        $this->assertSame(0, Visit::away()->count());
    }

    public function test_a_truck_that_left_unrecorded_does_not_swallow_its_next_arrival(): void
    {
        $this->record(['plate' => 'ABC-2000', 'direction' => 'out']);
        $this->record(['plate' => 'ABC-2000']);

        $this->assertSame(2, Visit::count());
    }

    public function test_a_visitor_may_come_without_a_car_but_not_without_a_name(): void
    {
        $this->record(['kind' => 'visitor'])->assertSessionHasErrors('plate');
        $this->record(['kind' => 'visitor', 'name' => 'Test Person', 'reason' => 'Meeting'])->assertSessionHasNoErrors();
        $this->assertSame(1, Visit::onSite()->count());
    }

    public function test_a_plate_typed_on_an_order_row_stays_with_the_order(): void
    {
        $this->artisan('demo:orders')->assertSuccessful();
        $order = Order::where('code', 'DEMO-1002')->firstOrFail();

        $this->record(['order_id' => $order->id, 'plate' => 'XYZ 5555']);

        $visit = Visit::sole();
        $this->assertSame([$order->id, 'DEMO-1002', 'Corner Stores'], [$visit->order_id, $visit->order_code, $visit->company]);
        $this->actingAs($this->person('guard'))->get('/gate')->assertOk()->assertSee('XYZ 5555')->assertSee('DEMO-1001');
        $this->actingAs($this->person('guard'))->get('/gate?tab=city&plate=abx1204')->assertOk()->assertSee('Blue Market');
    }

    public function test_a_wrong_entry_is_struck_through_not_removed(): void
    {
        $this->record(['plate' => 'ABC-3000']);
        $this->actingAs($this->person('guard'))->post('/gate/'.Visit::sole()->id.'/cancel', ['cancel_reason' => 'typo'])->assertSessionHasNoErrors();

        $this->assertSame(1, Visit::count());
        $this->assertSame(0, Visit::onSite()->count());
    }

    public function test_who_may_do_what(): void
    {
        $this->record(['plate' => 'ABC-4000']);
        $visit = Visit::sole();

        $this->record(['plate' => 'ABC-4001'], 'viewer')->assertForbidden();
        $this->actingAs($this->person('viewer'))->get('/gate')->assertOk()->assertDontSee('name="direction"', false);
        foreach (['viewer', 'auditor'] as $who) {
            $this->actingAs($this->person($who))->get('/log')->assertOk()->assertSee('ABC-4000');
            $this->actingAs($this->person($who))->get('/on-site')->assertOk()->assertSee('ABC-4000');
        }
        $this->actingAs($this->person('guard'))->get('/log/export.xlsx')->assertForbidden();
        $this->actingAs($this->person('viewer'))->get('/log/export.xlsx')->assertOk();
        $this->actingAs($this->person('viewer'))->get('/log/export.pdf')->assertOk();

        // A guard at another gate neither reads nor closes this one's entries.
        $this->person('guard')->update(['site_id' => $this->site('south')->id]);
        $this->actingAs($this->person('guard'))->get('/log?site='.$visit->site_id)->assertOk()->assertDontSee('ABC-4000');
        $this->actingAs($this->person('guard'))->post("/gate/{$visit->id}/close")->assertForbidden();
    }

    public function test_every_page_opens_in_both_languages(): void
    {
        foreach (['el', 'en'] as $locale) {
            $admin = $this->person('admin');
            $admin->update(['locale' => $locale]);
            foreach (['/gate', '/on-site', '/log', '/profile', '/privacy', '/admin/users', '/admin/users/create', '/admin/sites', '/admin/departments', '/admin/audit', '/admin/settings', '/admin/entra'] as $url) {
                $this->actingAs($admin)->get($url)->assertOk()->assertDontSeeText('gate.nav')->assertDontSeeText('ui.nav')->assertDontSeeText('admin.nav');
            }
        }
    }

    public function test_a_guard_without_a_fixed_gate_reads_the_one_they_chose(): void
    {
        $this->person('guard')->update(['site_id' => null]);
        $this->actingAs($this->person('guard'))->get('/gate?site='.$this->site('south')->id)->assertOk();
        $this->record(['plate' => 'ABC-6000']);

        $this->actingAs($this->person('guard'))->get('/on-site')->assertOk()->assertSee('ABC-6000');
        $this->actingAs($this->person('guard'))->get('/log')->assertOk()->assertSee('ABC-6000');
    }

    public function test_old_entries_lose_their_personal_data(): void
    {
        $this->record(['plate' => 'ABC-5000', 'name' => 'Test Person', 'company' => 'Some Co']);
        $this->travel(13)->months();
        $this->artisan('privacy:prune')->assertSuccessful();

        $visit = Visit::sole();
        $this->assertNull($visit->plate);
        $this->assertNull($visit->name);
        $this->assertNull($visit->company);
        $this->assertNotNull($visit->arrived_at);
    }

    public function test_the_office_fills_in_the_list_without_recording_at_the_gate(): void
    {
        $this->artisan('demo:orders')->assertSuccessful();
        $this->person('viewer')->update(['role' => 'office']);
        $order = Order::where('code', 'DEMO-1002')->firstOrFail();

        $this->actingAs($this->person('viewer'))->post("/gate/orders/{$order->id}", ['carrier' => 'Other Haul', 'plate' => 'kkk 1'])->assertSessionHasNoErrors();
        $this->actingAs($this->person('viewer'))->get('/gate')->assertOk()->assertSee('Other Haul')->assertSee('KKK 1');
        $this->record(['plate' => 'KKK 1'], 'viewer')->assertForbidden();

        // A new copy from the ERP does not wipe what was typed.
        $this->artisan('demo:orders');
        $this->actingAs($this->person('viewer'))->get('/gate')->assertSee('Other Haul');
    }

    public function test_an_order_in_production_leaves_the_list_until_it_is_invoiced(): void
    {
        $this->artisan('demo:orders');
        $order = Order::where('code', 'DEMO-1002')->firstOrFail();

        $this->actingAs($this->person('guard'))->post('/gate/production', ['orders' => [$order->id]])->assertSessionHasNoErrors();
        $this->actingAs($this->person('guard'))->get('/gate?tab=city')->assertDontSee('DEMO-1002');
        $this->actingAs($this->person('guard'))->get('/gate?tab=production')->assertSee('DEMO-1002');

        app(OrderFeed::class)->store(today_local()->toDateString(), [['ref' => $order->ref, 'code' => 'DEMO-1002', 'tab' => 'city', 'timolo' => 1]]);
        $this->assertSame(0, ProductionOrder::open()->count());
    }
}
