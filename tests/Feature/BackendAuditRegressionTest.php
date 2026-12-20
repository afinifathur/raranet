<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\CustomerStatus;
use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Region;
use App\Models\User;
use App\Services\BillingService;
use App\Services\CustomerCodeGenerator;
use App\Services\PaymentService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class BackendAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    private BillingService $billingService;
    private PaymentService $paymentService;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->billingService = app(BillingService::class);
        $this->paymentService = app(PaymentService::class);
        $this->admin = User::factory()->create();
    }

    /**
     * Audit Test F: billing_day 29/30/31 on shorter months (February, April).
     */
    public function test_billing_day_31_is_capped_correctly_on_short_months(): void
    {
        $package = Package::factory()->create(['price' => 100000]);
        $customer = Customer::factory()->create([
            'package_id' => $package->id,
            'billing_day' => 31,
            'status' => CustomerStatus::ACTIVE,
        ]);

        // February 2026 (non-leap year -> 28 days)
        $billingFeb = $this->billingService->generateForCustomer($customer, '2026-02-01');
        $this->assertEquals('2026-02-28', $billingFeb->due_date->toDateString());

        // February 2028 (leap year -> 29 days)
        $billingFebLeap = $this->billingService->generateForCustomer($customer, '2028-02-01');
        $this->assertEquals('2028-02-29', $billingFebLeap->due_date->toDateString());

        // April 2026 (30 days)
        $billingApr = $this->billingService->generateForCustomer($customer, '2026-04-01');
        $this->assertEquals('2026-04-30', $billingApr->due_date->toDateString());

        // October 2026 (31 days)
        $billingOct = $this->billingService->generateForCustomer($customer, '2026-10-01');
        $this->assertEquals('2026-10-31', $billingOct->due_date->toDateString());
    }

    /**
     * Audit Test E & O: Soft deleted customer relationship preserved in historical billings & WhatsApp reminder.
     */
    public function test_soft_deleted_customer_is_accessible_via_billing_relation_and_whatsapp_service(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Pak Ahmad',
            'phone' => '081999888777',
            'status' => CustomerStatus::ACTIVE,
        ]);

        $billing = Billing::factory()->create([
            'customer_id' => $customer->id,
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        // Soft delete customer
        $customer->delete();
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        // Fresh load billing with customer relation
        $loadedBilling = Billing::with('customer')->find($billing->id);
        $this->assertNotNull($loadedBilling->customer);
        $this->assertEquals('Pak Ahmad', $loadedBilling->customer->name);

        // WhatsApp service should generate valid URL without throwing null errors
        $whatsAppService = app(WhatsAppService::class);
        $url = $whatsAppService->generateReminderUrl($loadedBilling);

        $this->assertStringContainsString('6281999888777', $url);
        $this->assertStringContainsString(rawurlencode('Pak Ahmad'), $url);
    }

    /**
     * Audit Test K & N: Payment cannot be accepted for an already PAID billing.
     */
    public function test_payment_is_rejected_on_already_paid_billing(): void
    {
        $billing = Billing::factory()->create([
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        // Settle the bill
        $this->paymentService->recordPayment(
            billing: $billing,
            amount: 100000,
            method: PaymentMethod::CASH,
            recordedBy: $this->admin
        );

        $billing->refresh();
        $this->assertEquals(BillingStatus::PAID, $billing->status);

        // Attempt second payment
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds remaining amount due (0)');

        $this->paymentService->recordPayment(
            billing: $billing,
            amount: 10000,
            method: PaymentMethod::CASH,
            recordedBy: $this->admin
        );
    }

    /**
     * Audit Test C: CustomerCodeGenerator sequence robustness with deleted records.
     */
    public function test_customer_code_generator_handles_deleted_records_and_custom_sequence(): void
    {
        $region = Region::factory()->create();
        $package = Package::factory()->create();

        $c1 = Customer::create([
            'customer_code' => 'USR-0005',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Custom Code Customer',
            'phone' => '081234567890',
            'billing_day' => 1,
            'started_at' => '2026-01-01',
        ]);

        // Delete c1
        $c1->delete();

        // Next generated code should be USR-0006
        $generator = app(CustomerCodeGenerator::class);
        $this->assertEquals('USR-0006', $generator->generate());

        $c2 = Customer::create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Auto Code Customer',
            'phone' => '081234567891',
            'billing_day' => 1,
            'started_at' => '2026-01-01',
        ]);

        $this->assertEquals('USR-0006', $c2->customer_code);
    }

    /**
     * Audit Test L: Package price mutation does not mutate existing billing history.
     */
    public function test_package_price_updates_do_not_alter_historical_billings(): void
    {
        $package = Package::factory()->create(['price' => 125000]);
        $customer = Customer::factory()->create(['package_id' => $package->id]);

        $billing = $this->billingService->generateForCustomer($customer, '2026-09-01');
        $this->assertEquals(125000.00, (float) $billing->package_price);
        $this->assertEquals(125000.00, (float) $billing->amount_due);

        // Price increases in October
        $package->update(['price' => 175000]);

        $billing->refresh();
        $this->assertEquals(125000.00, (float) $billing->package_price);
        $this->assertEquals(125000.00, (float) $billing->amount_due);

        // New billing for October uses the new price
        $billingOct = $this->billingService->generateForCustomer($customer, '2026-10-01');
        $this->assertEquals(175000.00, (float) $billingOct->package_price);
        $this->assertEquals(175000.00, (float) $billingOct->amount_due);
    }
}
