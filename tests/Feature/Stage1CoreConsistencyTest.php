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
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage1CoreConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_greeting_displays_authenticated_owner_and_admin_names(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Pak Sohib']);
        $admin = User::factory()->admin()->create(['name' => 'Mbak Rina']);

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Selamat Datang, Owner')
            ->assertDontSee('Selamat Datang, Admin')
            ->assertDontSee('Selamat Datang, Pak Sohib');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Selamat Datang, Admin')
            ->assertDontSee('Selamat Datang, Owner')
            ->assertDontSee('Selamat Datang, Mbak Rina');
    }

    public function test_dashboard_recent_payments_subtitle_reflects_actual_count(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        // 0 payments
        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Belum ada transaksi pembayaran yang tercatat')
            ->assertDontSee('5 transaksi pembayaran yang baru saja dicatat');

        // 1 payment
        $billing = Billing::factory()->create(['amount_due' => 110000]);
        Payment::factory()->create([
            'billing_id' => $billing->id,
            'amount' => 110000,
            'recorded_by' => $owner->id,
        ]);

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Menampilkan 1 transaksi pembayaran terbaru');

        // 6 payments -> capped at 5
        for ($i = 0; $i < 5; $i++) {
            $b = Billing::factory()->create(['amount_due' => 100000]);
            Payment::factory()->create([
                'billing_id' => $b->id,
                'amount' => 100000,
                'recorded_by' => $owner->id,
            ]);
        }

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Menampilkan 5 transaksi pembayaran terbaru');
    }

    public function test_dashboard_six_month_chart_does_not_overflow_on_days_29_30_31(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        foreach (['2026-03-29 10:00:00', '2026-03-30 10:00:00', '2026-03-31 10:00:00'] as $date) {
            Carbon::setTestNow($date);

            $response = $this->get('/dashboard');
            $response->assertStatus(200);

            $chartData = $response->viewData('chartData');
            $labels = array_column($chartData, 'label');

            $this->assertCount(6, $labels);
            $this->assertCount(6, array_unique($labels));
            $this->assertSame(['Okt 2025', 'Nov 2025', 'Des 2025', 'Jan 2026', 'Feb 2026', 'Mar 2026'], $labels);
        }

        Carbon::setTestNow();
    }

    public function test_generate_billing_rejects_invalid_period_inputs(): void
    {
        $admin = User::factory()->admin()->create();
        Customer::factory()->create(['status' => CustomerStatus::ACTIVE]);
        $this->actingAs($admin);

        foreach (['', 'invalid', '2026-13', '2019-12', '2099-01'] as $badPeriod) {
            $response = $this->from('/billings')->post('/billings/generate', [
                'period' => $badPeriod,
            ]);

            $response->assertRedirect('/billings');
            $response->assertSessionHasErrors('period');
        }

        $this->assertDatabaseCount('billings', 0);
    }

    public function test_generate_billing_is_idempotent_and_reports_created_existing_failed_summary(): void
    {
        $admin = User::factory()->admin()->create();
        $package = Package::factory()->create(['price' => 150000]);
        Customer::factory()->count(2)->create([
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);

        $this->actingAs($admin);

        // First run: 2 created, 0 existing
        $first = $this->post('/billings/generate', ['period' => '2026-11']);
        $first->assertRedirect(route('billings.index', ['period' => '2026-11']));
        $first->assertSessionHas('success', 'Proses tagihan November 2026: 2 dibuat, 0 sudah tersedia, 0 gagal.');
        $this->assertDatabaseCount('billings', 2);

        // Second run: 0 created, 2 existing, no duplicates
        $second = $this->post('/billings/generate', ['period' => '2026-11']);
        $second->assertRedirect(route('billings.index', ['period' => '2026-11']));
        $second->assertSessionHas('success', 'Proses tagihan November 2026: 0 dibuat, 2 sudah tersedia, 0 gagal.');
        $this->assertDatabaseCount('billings', 2);
    }

    public function test_generate_billing_rolls_back_entire_batch_on_failure(): void
    {
        $admin = User::factory()->admin()->create();
        $package = Package::factory()->create(['price' => 100000]);

        $firstCustomer = Customer::factory()->create([
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);
        $secondCustomer = Customer::factory()->create([
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);

        // Simulate failure on the 2nd customer after the 1st customer's billing is created
        $this->app->instance(BillingService::class, new class extends BillingService
        {
            public function generateForCustomer(
                Customer $customer,
                CarbonInterface|string $period,
                float $discount = 0.0
            ): Billing {
                if ($customer->id === Customer::max('id')) {
                    throw new \RuntimeException('Simulated failure on second customer.');
                }

                return parent::generateForCustomer($customer, $period, $discount);
            }
        });

        $this->actingAs($admin);
        $response = $this->post('/billings/generate', ['period' => '2026-12']);
        $response->assertRedirect(route('billings.index', ['period' => '2026-12']));
        $response->assertSessionHas('error');

        // Entire transaction rolled back: first customer's billing must NOT remain
        $this->assertDatabaseMissing('billings', ['customer_id' => $firstCustomer->id]);
        $this->assertDatabaseMissing('billings', ['customer_id' => $secondCustomer->id]);
        $this->assertDatabaseCount('billings', 0);
    }

    public function test_billing_and_payment_sql_aggregations_match_expected_totals(): void
    {
        Carbon::setTestNow('2026-10-15 12:00:00');

        $owner = User::factory()->owner()->create();
        $regionA = Region::factory()->create(['name' => 'Wilayah A']);
        $regionB = Region::factory()->create(['name' => 'Wilayah B']);

        $custA = Customer::factory()->create(['region_id' => $regionA->id]);
        $custB = Customer::factory()->create(['region_id' => $regionB->id]);

        $bPaid = Billing::factory()->create([
            'customer_id' => $custA->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-05',
            'amount_due' => 150000,
            'status' => BillingStatus::PAID,
        ]);
        $bPartial = Billing::factory()->create([
            'customer_id' => $custB->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-10', // overdue
            'amount_due' => 200000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Billing::factory()->create([
            'customer_id' => $custA->id,
            'billing_period' => '2026-09-01',
            'due_date' => '2026-09-10',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        Payment::factory()->create([
            'billing_id' => $bPaid->id,
            'amount' => 150000,
            'method' => PaymentMethod::CASH,
            'paid_at' => '2026-10-05 10:00:00',
            'recorded_by' => $owner->id,
        ]);
        Payment::factory()->create([
            'billing_id' => $bPartial->id,
            'amount' => 50000,
            'method' => PaymentMethod::TRANSFER,
            'paid_at' => '2026-10-11 14:00:00',
            'recorded_by' => $owner->id,
        ]);

        $this->actingAs($owner);

        $billingRes = $this->get('/billings?period=2026-10');
        $billingRes->assertStatus(200);
        $billingRes->assertViewHas('totalCount', 2);
        $billingRes->assertViewHas('paidCount', 1);
        $billingRes->assertViewHas('unpaidCount', 0);
        $billingRes->assertViewHas('partialCount', 1);
        $billingRes->assertViewHas('overdueCount', 1);
        $billingRes->assertViewHas('totalAmountDue', 350000.0);
        $billingRes->assertViewHas('totalPaidAmount', 200000.0);
        $billingRes->assertViewHas('totalOutstanding', 150000.0);

        $paymentRes = $this->get('/payments?date_from=2026-10-01&date_to=2026-10-31');
        $paymentRes->assertStatus(200);
        $paymentRes->assertViewHas('totalCount', 2);
        $paymentRes->assertViewHas('totalCollected', 200000.0);
        $paymentRes->assertViewHas('totalCash', 150000.0);
        $paymentRes->assertViewHas('totalTransfer', 50000.0);

        // Filtered by region A
        $paymentRegionRes = $this->get('/payments?date_from=2026-10-01&date_to=2026-10-31&region_id='.$regionA->id);
        $paymentRegionRes->assertStatus(200);
        $paymentRegionRes->assertViewHas('totalCount', 1);
        $paymentRegionRes->assertViewHas('totalCollected', 150000.0);
        $paymentRegionRes->assertViewHas('totalCash', 150000.0);
        $paymentRegionRes->assertViewHas('totalTransfer', 0.0);

        Carbon::setTestNow();
    }
}
