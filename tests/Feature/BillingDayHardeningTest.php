<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BillingDayHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_date_clamping_for_february_2027_and_leap_year_2028_preserves_customer_billing_day(): void
    {
        $billingService = app(BillingService::class);
        $package = Package::factory()->create(['price' => 150000]);
        $region = Region::factory()->create();

        $c30 = Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 30,
            'status' => CustomerStatus::ACTIVE,
        ]);

        $c29 = Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 29,
            'status' => CustomerStatus::ACTIVE,
        ]);

        $c31 = Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 31,
            'status' => CustomerStatus::ACTIVE,
        ]);

        $b30Feb2027 = $billingService->generateForCustomer($c30, '2027-02-01');
        $this->assertSame('2027-02-28', $b30Feb2027->due_date->toDateString());
        $this->assertSame(30, $c30->fresh()->billing_day);

        $b29Feb2028 = $billingService->generateForCustomer($c29, '2028-02-01');
        $this->assertSame('2028-02-29', $b29Feb2028->due_date->toDateString());
        $this->assertSame(29, $c29->fresh()->billing_day);

        $this->assertSame('2027-01-31', $billingService->generateForCustomer($c31, '2027-01-01')->due_date->toDateString());
        $this->assertSame('2027-04-30', $billingService->generateForCustomer($c31, '2027-04-01')->due_date->toDateString());
        $this->assertSame('2027-02-28', $billingService->generateForCustomer($c31, '2027-02-01')->due_date->toDateString());
        $this->assertSame('2028-02-29', $billingService->generateForCustomer($c31, '2028-02-01')->due_date->toDateString());
        $this->assertSame(31, $c31->fresh()->billing_day);
    }

    public function test_store_customer_request_validates_billing_day_between_1_and_31(): void
    {
        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['is_active' => true]);

        $basePayload = [
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Pelanggan Uji',
            'phone' => '081234567890',
            'started_at' => '2026-12-01',
        ];

        $this->actingAs($admin);

        // 0 rejected
        $this->post('/customers', array_merge($basePayload, ['billing_day' => 0]))
            ->assertSessionHasErrors('billing_day');

        // 32 rejected
        $this->post('/customers', array_merge($basePayload, ['billing_day' => 32]))
            ->assertSessionHasErrors('billing_day');

        // 1 accepted
        $this->post('/customers', array_merge($basePayload, ['name' => 'Pelanggan Day 1', 'billing_day' => 1]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertDatabaseHas('customers', ['name' => 'Pelanggan Day 1', 'billing_day' => 1]);

        // 31 accepted
        $this->post('/customers', array_merge($basePayload, ['name' => 'Pelanggan Day 31', 'billing_day' => 31]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertDatabaseHas('customers', ['name' => 'Pelanggan Day 31', 'billing_day' => 31]);
    }

    public function test_update_customer_request_validates_billing_day_between_1_and_31(): void
    {
        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['is_active' => true]);
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 4,
            'started_at' => '2026-12-01',
        ]);

        $basePayload = [
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'started_at' => '2026-12-01',
            'status' => CustomerStatus::ACTIVE->value,
        ];

        $this->actingAs($admin);

        // 0 rejected
        $this->put("/customers/{$customer->id}", array_merge($basePayload, ['billing_day' => 0]))
            ->assertSessionHasErrors('billing_day');
        $this->assertSame(4, $customer->fresh()->billing_day);

        // 32 rejected
        $this->put("/customers/{$customer->id}", array_merge($basePayload, ['billing_day' => 32]))
            ->assertSessionHasErrors('billing_day');
        $this->assertSame(4, $customer->fresh()->billing_day);

        // 1 accepted
        $this->put("/customers/{$customer->id}", array_merge($basePayload, ['billing_day' => 1]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame(1, $customer->fresh()->billing_day);

        // 31 accepted
        $this->put("/customers/{$customer->id}", array_merge($basePayload, ['billing_day' => 31]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame(31, $customer->fresh()->billing_day);
    }

    public function test_mysql_check_constraint_rejects_out_of_range_billing_day(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('CHECK constraint test applies to MySQL/MariaDB.');
        }

        $region = Region::factory()->create();
        $package = Package::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('customers')->insert([
            'customer_code' => 'TEST-CHK-001',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Invalid Day',
            'phone' => '081234567890',
            'billing_day' => 32,
            'started_at' => '2026-12-01',
            'status' => CustomerStatus::ACTIVE->value,
        ]);
    }
}
