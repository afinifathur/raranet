<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\CustomerStatus;
use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $paymentService;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentService = app(PaymentService::class);
        $this->admin = User::factory()->create();
    }

    public function test_cash_payment_fully_settles_billing_to_paid_status(): void
    {
        $billing = Billing::factory()->create([
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $payment = $this->paymentService->recordPayment(
            billing: $billing,
            amount: 150000,
            method: PaymentMethod::CASH,
            recordedBy: $this->admin,
            notes: 'Pembayaran tunai di kantor'
        );

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals(PaymentMethod::CASH, $payment->method);
        $this->assertEquals($this->admin->id, $payment->recorded_by);

        $billing->refresh();
        $this->assertEquals(BillingStatus::PAID, $billing->status);
        $this->assertEquals(150000.00, $billing->total_paid);
        $this->assertEquals(0.00, $billing->remaining_amount);
    }

    public function test_transfer_payment_fully_settles_billing_to_paid_status(): void
    {
        $billing = Billing::factory()->create([
            'amount_due' => 200000,
            'status' => BillingStatus::UNPAID,
        ]);

        $payment = $this->paymentService->recordPayment(
            billing: $billing,
            amount: 200000,
            method: PaymentMethod::TRANSFER,
            recordedBy: $this->admin,
            notes: 'Transfer BCA'
        );

        $this->assertEquals(PaymentMethod::TRANSFER, $payment->method);

        $billing->refresh();
        $this->assertEquals(BillingStatus::PAID, $billing->status);
        $this->assertEquals(200000.00, $billing->total_paid);
        $this->assertEquals(0.00, $billing->remaining_amount);
    }

    public function test_partial_payment_marks_billing_as_partial(): void
    {
        $billing = Billing::factory()->create([
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        // First payment of 50,000
        $this->paymentService->recordPayment(
            billing: $billing,
            amount: 50000,
            method: PaymentMethod::CASH,
            recordedBy: $this->admin
        );

        $billing->refresh();
        $this->assertEquals(BillingStatus::PARTIAL, $billing->status);
        $this->assertEquals(50000.00, $billing->total_paid);
        $this->assertEquals(50000.00, $billing->remaining_amount);

        // Second payment of 50,000
        $this->paymentService->recordPayment(
            billing: $billing,
            amount: 50000,
            method: PaymentMethod::TRANSFER,
            recordedBy: $this->admin
        );

        $billing->refresh();
        $this->assertEquals(BillingStatus::PAID, $billing->status);
        $this->assertEquals(100000.00, $billing->total_paid);
        $this->assertEquals(0.00, $billing->remaining_amount);
    }

    public function test_overpayment_is_rejected(): void
    {
        $billing = Billing::factory()->create([
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds remaining amount due');

        $this->paymentService->recordPayment(
            billing: $billing,
            amount: 120000,
            method: PaymentMethod::CASH,
            recordedBy: $this->admin
        );
    }

    public function test_deactivated_customer_preserves_complete_billing_and_payment_history(): void
    {
        $customer = Customer::factory()->create(['status' => CustomerStatus::ACTIVE]);
        $billing = Billing::factory()->create([
            'customer_id' => $customer->id,
            'amount_due' => 100000,
        ]);

        $payment = $this->paymentService->recordPayment(
            billing: $billing,
            amount: 100000,
            method: PaymentMethod::CASH,
            recordedBy: $this->admin
        );

        // Customer becomes inactive / soft deleted
        $customer->update(['status' => CustomerStatus::INACTIVE, 'ended_at' => now()->toDateString()]);
        $customer->delete();

        // Financial history is 100% preserved
        $this->assertDatabaseHas('billings', ['id' => $billing->id, 'customer_id' => $customer->id]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'billing_id' => $billing->id]);
        $this->assertEquals(1, $this->admin->payments()->count());
    }
}
