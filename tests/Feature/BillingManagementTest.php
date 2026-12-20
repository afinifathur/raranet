<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\CustomerStatus;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingManagementTest extends TestCase
{
    use RefreshDatabase;

    private BillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->billingService = app(BillingService::class);
    }

    public function test_billing_can_be_generated_with_due_date_derived_from_customer_billing_day(): void
    {
        $package = Package::factory()->create(['price' => 150000]);
        $customer = Customer::factory()->create([
            'package_id' => $package->id,
            'billing_day' => 4,
            'status' => CustomerStatus::ACTIVE,
        ]);

        $billing = $this->billingService->generateForCustomer($customer, '2026-10-01');

        $this->assertEquals($customer->id, $billing->customer_id);
        $this->assertEquals('2026-10-01', $billing->billing_period->toDateString());
        $this->assertEquals('2026-10-04', $billing->due_date->toDateString());
        $this->assertEquals(150000.00, (float) $billing->package_price);
        $this->assertEquals(0.00, (float) $billing->discount);
        $this->assertEquals(150000.00, (float) $billing->amount_due);
        $this->assertEquals(BillingStatus::UNPAID, $billing->status);
    }

    public function test_billing_cannot_duplicate_for_same_customer_and_period(): void
    {
        $package = Package::factory()->create(['price' => 100000]);
        $customer = Customer::factory()->create([
            'package_id' => $package->id,
            'billing_day' => 5,
        ]);

        $billing1 = $this->billingService->generateForCustomer($customer, '2026-10-01');
        $billing2 = $this->billingService->generateForCustomer($customer, '2026-10-01');

        $this->assertEquals($billing1->id, $billing2->id);
        $this->assertEquals(1, Billing::where('customer_id', $customer->id)->whereDate('billing_period', '2026-10-01')->count());
    }

    public function test_billing_uses_package_price_snapshot_and_is_immune_to_package_price_updates(): void
    {
        $package = Package::factory()->create(['price' => 150000]);
        $customer = Customer::factory()->create(['package_id' => $package->id]);

        $billing = $this->billingService->generateForCustomer($customer, '2026-10-01');
        $this->assertEquals(150000.00, (float) $billing->package_price);

        // Update package price in database to 175,000
        $package->update(['price' => 175000]);

        // Historical billing remains 150,000
        $billing->refresh();
        $this->assertEquals(150000.00, (float) $billing->package_price);
        $this->assertEquals(150000.00, (float) $billing->amount_due);
    }

    public function test_discount_reduces_amount_due(): void
    {
        $package = Package::factory()->create(['price' => 200000]);
        $customer = Customer::factory()->create(['package_id' => $package->id]);

        $billing = $this->billingService->generateForCustomer($customer, '2026-10-01', discount: 25000);

        $this->assertEquals(200000.00, (float) $billing->package_price);
        $this->assertEquals(25000.00, (float) $billing->discount);
        $this->assertEquals(175000.00, (float) $billing->amount_due);
    }

    public function test_unpaid_billing_past_due_date_is_recognized_as_overdue(): void
    {
        Carbon::setTestNow('2026-10-15');

        $billingPast = Billing::factory()->create([
            'due_date' => '2026-10-04',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $billingFuture = Billing::factory()->create([
            'due_date' => '2026-10-20',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $billingPaid = Billing::factory()->create([
            'due_date' => '2026-10-04',
            'amount_due' => 100000,
            'status' => BillingStatus::PAID,
        ]);

        $this->assertTrue($billingPast->isOverdue());
        $this->assertFalse($billingFuture->isOverdue());
        $this->assertFalse($billingPaid->isOverdue());

        $overdueQuery = Billing::overdue()->pluck('id')->toArray();
        $this->assertContains($billingPast->id, $overdueQuery);
        $this->assertNotContains($billingFuture->id, $overdueQuery);
        $this->assertNotContains($billingPaid->id, $overdueQuery);

        Carbon::setTestNow();
    }

    public function test_monthly_billing_generation_skips_inactive_customers_and_is_idempotent(): void
    {
        $package = Package::factory()->create(['price' => 100000]);

        $active1 = Customer::factory()->create(['package_id' => $package->id, 'status' => CustomerStatus::ACTIVE]);
        $active2 = Customer::factory()->create(['package_id' => $package->id, 'status' => CustomerStatus::ACTIVE]);
        $inactive = Customer::factory()->create(['package_id' => $package->id, 'status' => CustomerStatus::INACTIVE]);

        // First run
        $generated = $this->billingService->generateMonthlyBillings('2026-10-01');
        $this->assertCount(2, $generated);
        $this->assertEquals(2, Billing::count());

        $customerIds = Billing::pluck('customer_id')->toArray();
        $this->assertContains($active1->id, $customerIds);
        $this->assertContains($active2->id, $customerIds);
        $this->assertNotContains($inactive->id, $customerIds);

        // Second run (idempotency check)
        $secondRun = $this->billingService->generateMonthlyBillings('2026-10-01');
        $this->assertCount(2, $secondRun);
        $this->assertEquals(2, Billing::count()); // Still only 2 billings
    }
}
