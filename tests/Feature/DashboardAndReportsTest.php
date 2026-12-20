<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\CustomerStatus;
use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Region;
use App\Models\User;
use App\Services\DashboardQueryService;
use App\Services\ReportQueryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private DashboardQueryService $dashboardService;
    private ReportQueryService $reportService;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dashboardService = app(DashboardQueryService::class);
        $this->reportService = app(ReportQueryService::class);
        $this->admin = User::factory()->create();
    }

    public function test_dashboard_metrics_computes_accurate_aggregations(): void
    {
        Carbon::setTestNow('2026-10-15 10:00:00');

        $regionA = Region::factory()->create(['name' => 'Curah Waru']);
        $regionB = Region::factory()->create(['name' => 'Kepanjen']);

        $cust1 = Customer::factory()->create(['region_id' => $regionA->id, 'status' => CustomerStatus::ACTIVE]);
        $cust2 = Customer::factory()->create(['region_id' => $regionA->id, 'status' => CustomerStatus::ACTIVE]);
        $cust3 = Customer::factory()->create(['region_id' => $regionB->id, 'status' => CustomerStatus::INACTIVE]);

        // Billings for October 2026
        $billingPaid = Billing::factory()->create([
            'customer_id' => $cust1->id,
            'billing_period' => '2026-10-01',
            'amount_due' => 150000,
            'status' => BillingStatus::PAID,
        ]);
        Payment::factory()->create([
            'billing_id' => $billingPaid->id,
            'amount' => 150000,
            'method' => PaymentMethod::CASH,
            'paid_at' => '2026-10-05 10:00:00',
            'recorded_by' => $this->admin->id,
        ]);

        $billingPartial = Billing::factory()->create([
            'customer_id' => $cust2->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-10', // Overdue because today is Oct 15
            'amount_due' => 200000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Payment::factory()->create([
            'billing_id' => $billingPartial->id,
            'amount' => 50000,
            'method' => PaymentMethod::TRANSFER,
            'paid_at' => '2026-10-06 11:00:00',
            'recorded_by' => $this->admin->id,
        ]);

        $billingUnpaid = Billing::factory()->create([
            'customer_id' => $cust3->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-20', // Not overdue
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $metrics = $this->dashboardService->getMetrics(Carbon::parse('2026-10-01'));

        $this->assertEquals(2, $metrics['customers']['active']);
        $this->assertEquals(1, $metrics['customers']['inactive']);
        $this->assertEquals(3, $metrics['customers']['total']);

        $this->assertEquals(1, $metrics['billings']['paid']);
        $this->assertEquals(1, $metrics['billings']['unpaid']);
        $this->assertEquals(1, $metrics['billings']['partial']);
        $this->assertEquals(1, $metrics['billings']['overdue']); // $billingPartial is overdue

        $this->assertEquals(200000.00, $metrics['revenue']['total']); // 150k + 50k
        $this->assertEquals(150000.00, $metrics['revenue']['cash']);
        $this->assertEquals(50000.00, $metrics['revenue']['transfer']);
        // Outstanding: billingPartial remaining (150k) + billingUnpaid (100k) = 250k
        $this->assertEquals(250000.00, $metrics['revenue']['outstanding']);

        Carbon::setTestNow();
    }

    public function test_recap_by_month_and_by_date_and_by_region(): void
    {
        $regionWaru = Region::factory()->create(['name' => 'Curah Waru']);
        $regionMojo = Region::factory()->create(['name' => 'Mojosari']);

        $customerWaru = Customer::factory()->create(['region_id' => $regionWaru->id]);
        $customerMojo = Customer::factory()->create(['region_id' => $regionMojo->id]);

        $billingWaru = Billing::factory()->create(['customer_id' => $customerWaru->id]);
        $billingMojo = Billing::factory()->create(['customer_id' => $customerMojo->id]);

        // Payments
        Payment::factory()->create([
            'billing_id' => $billingWaru->id,
            'amount' => 100000,
            'method' => PaymentMethod::CASH,
            'paid_at' => '2026-10-04 09:00:00',
            'recorded_by' => $this->admin->id,
        ]);

        Payment::factory()->create([
            'billing_id' => $billingMojo->id,
            'amount' => 150000,
            'method' => PaymentMethod::TRANSFER,
            'paid_at' => '2026-10-04 14:00:00',
            'recorded_by' => $this->admin->id,
        ]);

        Payment::factory()->create([
            'billing_id' => $billingWaru->id,
            'amount' => 50000,
            'method' => PaymentMethod::CASH,
            'paid_at' => '2026-10-05 10:00:00',
            'recorded_by' => $this->admin->id,
        ]);

        // Monthly Recap
        $monthlyRecap = $this->reportService->getMonthlyRecap(2026);
        $this->assertCount(1, $monthlyRecap);
        $this->assertEquals('2026-10', $monthlyRecap[0]->period);
        $this->assertEquals(150000.00, (float) $monthlyRecap[0]->cash);
        $this->assertEquals(150000.00, (float) $monthlyRecap[0]->transfer);
        $this->assertEquals(300000.00, (float) $monthlyRecap[0]->total);

        // Daily Recap
        $dailyRecap = $this->reportService->getDailyRecap('2026-10-04', '2026-10-05');
        $this->assertCount(2, $dailyRecap);
        $this->assertEquals('2026-10-04', $dailyRecap[0]->date);
        $this->assertEquals(100000.00, (float) $dailyRecap[0]->cash);
        $this->assertEquals(150000.00, (float) $dailyRecap[0]->transfer);
        $this->assertEquals(250000.00, (float) $dailyRecap[0]->total);

        // Region Recap
        $regionRecap = $this->reportService->getRegionRecap();
        $this->assertCount(2, $regionRecap);

        $waruRow = $regionRecap->firstWhere('region_name', 'Curah Waru');
        $mojoRow = $regionRecap->firstWhere('region_name', 'Mojosari');

        $this->assertEquals(150000.00, (float) $waruRow->cash);
        $this->assertEquals(0.00, (float) $waruRow->transfer);
        $this->assertEquals(150000.00, (float) $waruRow->total);

        $this->assertEquals(0.00, (float) $mojoRow->cash);
        $this->assertEquals(150000.00, (float) $mojoRow->transfer);
        $this->assertEquals(150000.00, (float) $mojoRow->total);
    }
}
