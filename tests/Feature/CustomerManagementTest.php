<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_be_created_with_auto_generated_code(): void
    {
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 150000]);

        $customer1 = Customer::create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'address' => 'Jl. Mawar No. 10',
            'billing_day' => 4,
            'started_at' => '2026-10-01',
            'status' => CustomerStatus::ACTIVE,
        ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer1->id,
            'name' => 'Budi Santoso',
            'customer_code' => 'USR-0001',
            'billing_day' => 4,
        ]);

        $customer2 = Customer::create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Siti Aminah',
            'phone' => '081234567891',
            'billing_day' => 10,
            'started_at' => '2026-10-01',
            'status' => CustomerStatus::ACTIVE,
        ]);

        $this->assertEquals('USR-0002', $customer2->customer_code);
    }

    public function test_customer_code_must_be_unique(): void
    {
        $region = Region::factory()->create();
        $package = Package::factory()->create();

        Customer::create([
            'customer_code' => 'USR-0001',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Customer A',
            'phone' => '081234567890',
            'billing_day' => 5,
            'started_at' => '2026-10-01',
        ]);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        Customer::create([
            'customer_code' => 'USR-0001',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Customer B',
            'phone' => '081234567891',
            'billing_day' => 6,
            'started_at' => '2026-10-01',
        ]);
    }

    public function test_inactive_package_cannot_be_selected_for_new_customer(): void
    {
        $region = Region::factory()->create();
        $inactivePackage = Package::factory()->inactive()->create();

        $request = new StoreCustomerRequest();
        $validator = Validator::make([
            'region_id' => $region->id,
            'package_id' => $inactivePackage->id,
            'name' => 'Test Customer',
            'phone' => '081234567890',
            'billing_day' => 5,
            'started_at' => '2026-10-01',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('package_id', $validator->errors()->toArray());
    }

    public function test_deactivated_or_soft_deleted_customer_preserves_relationships(): void
    {
        $customer = Customer::factory()->create([
            'status' => CustomerStatus::ACTIVE,
        ]);

        // Soft delete customer
        $customer->delete();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
        $this->assertNotNull(Customer::withTrashed()->find($customer->id));
    }
}
