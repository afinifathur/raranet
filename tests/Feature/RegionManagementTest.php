<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_regions_receive_sequential_sort_order_starting_from_one(): void
    {
        $r1 = Region::factory()->create(['name' => 'ZETA']);
        $r2 = Region::factory()->create(['name' => 'ALPHA']);
        $r3 = Region::factory()->create(['name' => 'BETA']);

        $this->assertSame(1, $r1->sort_order);
        $this->assertSame(2, $r2->sort_order);
        $this->assertSame(3, $r3->sort_order);

        $orderedNames = Region::ordered()->pluck('name')->all();
        $this->assertSame(['ZETA', 'ALPHA', 'BETA'], $orderedNames);
    }

    public function test_regions_page_displays_sort_order_not_id_and_accurate_customer_counts(): void
    {
        $owner = User::factory()->owner()->create();
        $package = Package::factory()->create();

        // Create region with explicit sort_order different from its DB id
        $first = Region::factory()->create(['name' => 'SELATAN REL', 'sort_order' => 2]);
        $second = Region::factory()->create(['name' => 'BANGSALSARI', 'sort_order' => 1]);

        Customer::factory()->count(2)->create([
            'region_id' => $second->id,
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);
        Customer::factory()->create([
            'region_id' => $second->id,
            'package_id' => $package->id,
            'status' => CustomerStatus::INACTIVE,
        ]);

        $response = $this->actingAs($owner)->get('/regions');
        $response->assertOk()
            ->assertSeeInOrder(['BANGSALSARI', 'SELATAN REL'])
            ->assertSee('No.')
            ->assertSee('Nama Wilayah / Area')
            ->assertSee('Pelanggan Aktif')
            ->assertSee('Total Terdaftar');

        $regions = $response->viewData('regions');
        $bangsalsari = $regions->firstWhere('id', $second->id);
        $this->assertSame(1, $bangsalsari->sort_order);
        $this->assertSame(2, $bangsalsari->active_customers_count);
        $this->assertSame(3, $bangsalsari->total_customers_count);
    }

    public function test_owner_can_create_update_and_reorder_regions_without_changing_customer_relations(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();

        $r1 = Region::factory()->create(['name' => 'KRAJAN']);
        $r2 = Region::factory()->create(['name' => 'PASAR']);
        $customer = Customer::factory()->create(['region_id' => $r2->id]);

        // Admin cannot access or modify regions
        $this->actingAs($admin)->get('/regions')->assertForbidden();
        $this->actingAs($admin)->patch(route('regions.move', $r2), ['direction' => 'up'])->assertForbidden();

        // Owner creates a new region -> gets sort_order 3
        $this->actingAs($owner)
            ->post('/regions', ['name' => 'UTARA REL'])
            ->assertRedirect('/regions');

        $r3 = Region::where('name', 'UTARA REL')->firstOrFail();
        $this->assertSame(3, $r3->sort_order);

        // Owner updates region name
        $this->actingAs($owner)
            ->put("/regions/{$r3->id}", ['name' => 'UTARA REL BARU'])
            ->assertRedirect('/regions');
        $this->assertSame('UTARA REL BARU', $r3->fresh()->name);

        // Owner moves PASAR up -> becomes sort_order 1, KRAJAN becomes 2
        $this->actingAs($owner)
            ->patch(route('regions.move', $r2), ['direction' => 'up'])
            ->assertRedirect('/regions');

        $this->assertSame(1, $r2->fresh()->sort_order);
        $this->assertSame(2, $r1->fresh()->sort_order);
        $this->assertSame(3, $r3->fresh()->sort_order);

        // Customer relation remains intact
        $this->assertSame($r2->id, $customer->fresh()->region_id);
    }

    public function test_operational_pages_and_region_dropdowns_follow_sort_order(): void
    {
        $owner = User::factory()->owner()->create();

        Region::factory()->create(['name' => 'ZETA AREA', 'sort_order' => 1]);
        Region::factory()->create(['name' => 'ALPHA AREA', 'sort_order' => 2]);

        $this->actingAs($owner);

        foreach (['/customers', '/billings', '/billing-calendar'] as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $res->assertSeeInOrder(['ZETA AREA', 'ALPHA AREA']);
        }
    }
}
