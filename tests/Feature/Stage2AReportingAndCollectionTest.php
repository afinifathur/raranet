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
use App\Services\ReportExportService;
use App\Services\ReportQueryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class Stage2AReportingAndCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_owner_and_admin_can_access_all_tabs_and_exports_while_guest_is_redirected(): void
    {
        $region = Region::factory()->create();
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();

        // Guest redirected to login
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/reports/export/xlsx')->assertRedirect('/login');
        $this->get('/reports/export/pdf')->assertRedirect('/login');

        foreach ([$owner, $admin] as $user) {
            $this->actingAs($user);

            $this->get('/reports')->assertStatus(200)->assertSee('Penerimaan Kas');
            $this->get('/reports?tab=receivables')->assertStatus(200)->assertSee('Laporan Piutang');
            $this->get('/reports?tab=collection')->assertStatus(200)->assertSee('Daftar Penagihan Lapangan');

            $this->get('/reports/export/xlsx?tab=receipts')->assertStatus(200);
            $this->get('/reports/export/pdf?tab=receipts')->assertStatus(200);
            $this->get('/reports/export/xlsx?tab=receivables')->assertStatus(200);
            $this->get('/reports/export/pdf?tab=receivables')->assertStatus(200);
            $this->get('/reports/export/xlsx?tab=collection')->assertStatus(200);
            $this->get('/reports/export/pdf?tab=collection&region_id='.$region->id.'&period='.now('Asia/Jakarta')->format('Y-m'))
                ->assertStatus(200);
        }
    }

    public function test_filter_validation_rejects_invalid_inputs_without_500(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->from('/reports')->get('/reports?tab=invalid')->assertRedirect('/reports')->assertSessionHasErrors('tab');
        $this->from('/reports')->get('/reports?tab=receipts&date_from=not-a-date')->assertRedirect('/reports')->assertSessionHasErrors('date_from');
        $this->from('/reports')->get('/reports?tab=receipts&date_from=2026-10-10&date_to=2026-10-01')->assertRedirect('/reports')->assertSessionHasErrors('date_to');
        $this->from('/reports')->get('/reports?tab=collection&period=2026-99')->assertRedirect('/reports')->assertSessionHasErrors('period');
        $this->from('/reports')->get('/reports?tab=collection&region_id=999999')->assertRedirect('/reports')->assertSessionHasErrors('region_id');
        $this->from('/reports')->get('/reports?tab=collection&status=INVALID')->assertRedirect('/reports')->assertSessionHasErrors('status');
    }

    public function test_receipts_use_paid_at_handles_partial_cross_period_and_ignores_zero_rp_paid_without_payment(): void
    {
        $service = app(ReportQueryService::class);
        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create(['name' => 'Timur']);
        $customer = Customer::factory()->create(['region_id' => $region->id]);

        // 1. October invoice paid partially in November (cross-period)
        $octBilling = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-10-01',
            'amount_due' => 200000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Payment::factory()->create([
            'billing_id' => $octBilling->id,
            'amount' => 75000,
            'method' => PaymentMethod::TRANSFER,
            'paid_at' => '2026-11-03 14:00:00',
            'recorded_by' => $admin->id,
        ]);

        // 2. Rp 0 invoice marked PAID with NO Payment record -> must NOT count as cash/transfer revenue
        Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-11-01',
            'package_price' => 0,
            'amount_due' => 0,
            'status' => BillingStatus::PAID,
        ]);

        $octSummary = $service->getReceiptsSummary('2026-10-01', '2026-10-31');
        $this->assertSame(0.0, $octSummary['total']);
        $this->assertSame(0, $octSummary['transactions']);

        $novSummary = $service->getReceiptsSummary('2026-11-01', '2026-11-30', $region->id);
        $this->assertSame(75000.0, $novSummary['total']);
        $this->assertSame(0.0, $novSummary['cash']);
        $this->assertSame(75000.0, $novSummary['transfer']);
        $this->assertSame(1, $novSummary['transactions']);
    }

    public function test_receivables_pre_aggregates_multiple_partial_payments_and_computes_overdue_in_jakarta_tz(): void
    {
        // Set time to 2026-10-10 00:30 WIB (which is still 2026-10-09 17:30 UTC!)
        Carbon::setTestNow(Carbon::create(2026, 10, 10, 0, 30, 0, 'Asia/Jakarta'));

        $service = app(ReportQueryService::class);
        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create(['name' => 'Barat']);
        $customer = Customer::factory()->create(['region_id' => $region->id]);

        // Invoice with 2 partial payments (must NOT double-count amount_due!)
        $billing = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-09', // Yesterday in Asia/Jakarta -> OVERDUE
            'amount_due' => 300000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Payment::factory()->create([
            'billing_id' => $billing->id,
            'amount' => 50000,
            'paid_at' => '2026-10-05 10:00:00',
            'recorded_by' => $admin->id,
        ]);
        Payment::factory()->create([
            'billing_id' => $billing->id,
            'amount' => 70000,
            'paid_at' => '2026-10-08 10:00:00',
            'recorded_by' => $admin->id,
        ]);

        $report = $service->getReceivablesReport(null, $region->id);

        $this->assertSame(300000.0, $report['kpi']['total_amount_due']);
        $this->assertSame(120000.0, $report['kpi']['total_paid']);
        $this->assertSame(180000.0, $report['kpi']['total_outstanding']);
        $this->assertSame(1, $report['kpi']['unpaid_count']);
        $this->assertSame(1, $report['kpi']['overdue_count']);

        Carbon::setTestNow();
    }

    public function test_field_collection_includes_inactive_and_soft_deleted_customers_and_excludes_paid(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $service = app(ReportQueryService::class);
        $regionA = Region::factory()->create(['name' => 'Utara']);
        $regionB = Region::factory()->create(['name' => 'Selatan']);
        $package = Package::factory()->create(['name' => 'Paket 10M', 'price' => 150000]);

        $inactiveCust = Customer::factory()->create([
            'region_id' => $regionA->id,
            'package_id' => $package->id,
            'status' => CustomerStatus::INACTIVE,
        ]);
        $deletedCust = Customer::factory()->create([
            'region_id' => $regionA->id,
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);
        $deletedCust->delete();

        $paidCust = Customer::factory()->create([
            'region_id' => $regionA->id,
            'package_id' => $package->id,
        ]);
        $otherRegionCust = Customer::factory()->create([
            'region_id' => $regionB->id,
            'package_id' => $package->id,
        ]);

        Billing::factory()->create([
            'customer_id' => $inactiveCust->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-10',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);
        Billing::factory()->create([
            'customer_id' => $deletedCust->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-20',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);
        Billing::factory()->create([
            'customer_id' => $paidCust->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-10',
            'amount_due' => 150000,
            'status' => BillingStatus::PAID,
        ]);
        Billing::factory()->create([
            'customer_id' => $otherRegionCust->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-10',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $summary = $service->getCollectionSummary('2026-10', $regionA->id, 'OPEN');
        $rows = $service->buildCollectionQuery('2026-10', $regionA->id, 'OPEN')->get();

        $this->assertSame(2, $summary['customer_count']);
        $this->assertSame(2, $summary['invoice_count']);
        $this->assertSame(300000.0, $summary['total_outstanding']);
        $this->assertCount(2, $rows);

        Carbon::setTestNow();
    }

    public function test_exports_hide_nik_sanitize_xlsx_formulas_and_enforce_collection_pdf_guards(): void
    {
        $owner = User::factory()->owner()->create();
        $region = Region::factory()->create(['name' => 'Krajan']);
        $package = Package::factory()->create(['name' => 'Home 20M', 'price' => 150000]);

        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => '=CMD("calc")',
            'address' => 'Jl. Mawar No. 5',
            'nik' => '3509099988776655',
        ]);
        Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-05',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($owner);

        // 1. HTML does NOT contain NIK
        $htmlRes = $this->get('/reports?tab=collection&period=2026-10&region_id='.$region->id);
        $htmlRes->assertStatus(200);
        $htmlRes->assertDontSee('3509099988776655');

        // 2. XLSX export streams valid workbook, sanitizes formula, and excludes NIK
        $xlsxRes = $this->get('/reports/export/xlsx?tab=collection&period=2026-10&region_id='.$region->id);
        $xlsxRes->assertStatus(200);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'raranet_test_').'.xlsx';
        file_put_contents($tmpXlsx, $xlsxRes->streamedContent());

        try {
            $reader = new Reader;
            $reader->open($tmpXlsx);
            $allCells = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    foreach ($row->toArray() as $val) {
                        $allCells[] = (string) $val;
                    }
                }
            }
            $reader->close();

            $joined = implode('|', $allCells);
            $this->assertStringNotContainsString('3509099988776655', $joined);
            $this->assertContains("'=CMD(\"calc\")", $allCells);
        } finally {
            @unlink($tmpXlsx);
        }

        // 3. Collection PDF requires region & period
        $this->get('/reports/export/pdf?tab=collection&period=2026-10')
            ->assertRedirect()
            ->assertSessionHas('warning');

        // 4. Collection PDF with region & period returns valid PDF binary
        $pdfRes = $this->get('/reports/export/pdf?tab=collection&period=2026-10&region_id='.$region->id);
        $pdfRes->assertStatus(200);
        $pdfBytes = $pdfRes->streamedContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
    }

    public function test_large_collection_xlsx_streaming_and_pdf_row_limit_guard(): void
    {
        $owner = User::factory()->owner()->create();
        $region = Region::factory()->create(['name' => 'Padat']);
        $package = Package::factory()->create(['price' => 100000]);

        $customers = Customer::factory()->count(ReportExportService::MAX_COLLECTION_PDF_ROWS + 5)->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
        ]);

        $rowsToInsert = $customers->map(fn (Customer $c) => [
            'customer_id' => $c->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-10',
            'package_price' => 100000,
            'discount' => 0,
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID->value,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        foreach (array_chunk($rowsToInsert, 200) as $chunk) {
            Billing::insert($chunk);
        }

        $this->actingAs($owner);

        // PDF blocked cleanly when exceeding MAX_COLLECTION_PDF_ROWS
        $this->get('/reports/export/pdf?tab=collection&period=2026-10&region_id='.$region->id)
            ->assertRedirect()
            ->assertSessionHas('warning');

        // XLSX streaming handles >500 rows cleanly
        $xlsxRes = $this->get('/reports/export/xlsx?tab=collection&period=2026-10&region_id='.$region->id);
        $xlsxRes->assertStatus(200);
        $content = $xlsxRes->streamedContent();
        $this->assertNotEmpty($content);
    }

    public function test_monthly_receipts_export_uses_full_selected_year_and_region_filter(): void
    {
        $owner = User::factory()->owner()->create();
        $regionA = Region::factory()->create(['name' => 'Wilayah 2025 A']);
        $regionB = Region::factory()->create(['name' => 'Wilayah 2025 B']);

        $custA = Customer::factory()->create(['region_id' => $regionA->id, 'name' => 'Pelanggan A 2025']);
        $custB = Customer::factory()->create(['region_id' => $regionB->id, 'name' => 'Pelanggan B 2025']);

        $billA2025 = Billing::factory()->create(['customer_id' => $custA->id, 'billing_period' => '2025-05-01', 'amount_due' => 100000]);
        $billA2026 = Billing::factory()->create(['customer_id' => $custA->id, 'billing_period' => '2026-01-01', 'amount_due' => 250000]);
        $billB2025 = Billing::factory()->create(['customer_id' => $custB->id, 'billing_period' => '2025-06-01', 'amount_due' => 175000]);

        Payment::factory()->create([
            'billing_id' => $billA2025->id,
            'amount' => 100000,
            'method' => PaymentMethod::CASH,
            'paid_at' => '2025-05-10 10:00:00',
            'recorded_by' => $owner->id,
        ]);
        Payment::factory()->create([
            'billing_id' => $billA2026->id,
            'amount' => 250000,
            'method' => PaymentMethod::TRANSFER,
            'paid_at' => '2026-01-15 10:00:00',
            'recorded_by' => $owner->id,
        ]);
        Payment::factory()->create([
            'billing_id' => $billB2025->id,
            'amount' => 175000,
            'method' => PaymentMethod::CASH,
            'paid_at' => '2025-06-12 10:00:00',
            'recorded_by' => $owner->id,
        ]);

        $this->actingAs($owner);

        // 1. UI header export links on mode=monthly&year=2025 carry mode=monthly, year=2025, region_id
        $pageRes = $this->get('/reports?tab=receipts&mode=monthly&year=2025&region_id='.$regionA->id);
        $pageRes->assertStatus(200);
        $pageRes->assertSee('reports/export/xlsx?tab=receipts&amp;mode=monthly&amp;year=2025&amp;region_id='.$regionA->id, false);
        $pageRes->assertSee('reports/export/pdf?tab=receipts&amp;mode=monthly&amp;year=2025&amp;region_id='.$regionA->id, false);

        // 2. XLSX export exports 2025-01-01..2025-12-31 for regionA only (100,000)
        $xlsxRes = $this->get('/reports/export/xlsx?tab=receipts&mode=monthly&year=2025&region_id='.$regionA->id);
        $xlsxRes->assertStatus(200);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'raranet_monthly_').'.xlsx';
        file_put_contents($tmpXlsx, $xlsxRes->streamedContent());

        try {
            $reader = new Reader;
            $reader->open($tmpXlsx);
            $allCells = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    foreach ($row->toArray() as $val) {
                        $allCells[] = (string) $val;
                    }
                }
            }
            $reader->close();

            $joined = implode('|', $allCells);
            $this->assertStringContainsString('2025-01-01 s/d 2025-12-31', $joined);
            $this->assertStringContainsString('Pelanggan A 2025', $joined);
            $this->assertStringNotContainsString('Pelanggan B 2025', $joined);
            $this->assertContains('100000', $allCells);
            $this->assertNotContains('250000', $allCells);
        } finally {
            @unlink($tmpXlsx);
        }

        // 3. PDF export with same monthly params returns valid PDF
        $pdfRes = $this->get('/reports/export/pdf?tab=receipts&mode=monthly&year=2025&region_id='.$regionA->id);
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfRes->streamedContent());

        // 4. Daily/custom date mode has zero regression
        $dailyPage = $this->get('/reports?tab=receipts&mode=daily&date_from=2026-01-01&date_to=2026-01-31&region_id='.$regionA->id);
        $dailyPage->assertStatus(200);
        $dailyPage->assertSee('reports/export/xlsx?tab=receipts&amp;mode=daily&amp;date_from=2026-01-01&amp;date_to=2026-01-31&amp;region_id='.$regionA->id, false);
    }

    public function test_collection_pdf_button_is_disabled_without_region_and_enabled_with_region(): void
    {
        $owner = User::factory()->owner()->create();
        $region = Region::factory()->create(['name' => 'Krajan UI']);
        $this->actingAs($owner);

        // Without region_id: disabled button + helper text, XLSX link still active
        $noRegion = $this->get('/reports?tab=collection&period=2026-10&status=OPEN');
        $noRegion->assertStatus(200);
        $noRegion->assertSee('Pilih wilayah terlebih dahulu untuk mencetak PDF.');
        $noRegion->assertSee('disabled');
        $noRegion->assertSee('reports/export/xlsx?tab=collection&amp;period=2026-10&amp;status=OPEN', false);
        $noRegion->assertDontSee('reports/export/pdf?tab=collection', false);

        // With region_id: active PDF link, helper text hidden
        $withRegion = $this->get('/reports?tab=collection&period=2026-10&region_id='.$region->id.'&status=OPEN');
        $withRegion->assertStatus(200);
        $withRegion->assertDontSee('Pilih wilayah terlebih dahulu untuk mencetak PDF.');
        $withRegion->assertSee('reports/export/pdf?tab=collection&amp;period=2026-10&amp;region_id='.$region->id.'&amp;status=OPEN', false);
    }
}
