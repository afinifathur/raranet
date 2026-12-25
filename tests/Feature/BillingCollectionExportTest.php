<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Region;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class BillingCollectionExportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<list<string>>
     */
    private function readXlsxRows(string $binary): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'raranet_bill_col_').'.xlsx';
        file_put_contents($tmp, $binary);

        try {
            $reader = new Reader;
            $reader->open($tmp);
            $rows = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(static fn ($v) => (string) $v, $row->toArray());
                }
            }
            $reader->close();

            return $rows;
        } finally {
            @unlink($tmp);
        }
    }

    public function test_download_button_is_visible_on_billings_index_with_active_filters_and_rbac_enforced(): void
    {
        $region = Region::factory()->create(['name' => 'Krajan']);
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();

        $this->get('/billings/export-collection')->assertRedirect('/login');

        foreach ([$owner, $admin] as $user) {
            $this->actingAs($user);

            $res = $this->get('/billings?period=2026-10&region_id='.$region->id.'&status=UNPAID&search=Budi');
            $res->assertStatus(200);
            $res->assertSee('Download Daftar Penagihan');
            $res->assertSee(
                'billings/export-collection?period=2026-10&amp;region_id='.$region->id.'&amp;status=UNPAID&amp;search=Budi',
                false
            );
        }
    }

    public function test_exports_exact_columns_empty_manual_fields_no_sensitive_data_and_no_duplicates(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $regionA = Region::factory()->create(['name' => 'Selatan Rel']);
        $regionB = Region::factory()->create(['name' => 'Utara Rel']);
        $package = Package::factory()->create(['name' => 'Paket 10M', 'price' => 150000]);

        $custUnpaid = Customer::factory()->create([
            'region_id' => $regionA->id,
            'package_id' => $package->id,
            'name' => 'Siti Aminah',
            'phone' => '081234567899',
            'nik' => '3509091234567890',
        ]);
        $custPartial = Customer::factory()->create([
            'region_id' => $regionA->id,
            'package_id' => $package->id,
            'name' => 'Budi Santoso',
            'phone' => '081299998888',
            'nik' => '3509099876543210',
        ]);
        $custPaid = Customer::factory()->create([
            'region_id' => $regionA->id,
            'package_id' => $package->id,
            'name' => 'Lunas Jaya',
        ]);
        $custOtherMonth = Customer::factory()->create([
            'region_id' => $regionA->id,
            'package_id' => $package->id,
            'name' => 'Bulan Lain',
        ]);
        $custOtherRegion = Customer::factory()->create([
            'region_id' => $regionB->id,
            'package_id' => $package->id,
            'name' => 'Wilayah Lain',
        ]);

        // Unpaid in Oct 2026
        Billing::factory()->create([
            'customer_id' => $custUnpaid->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-05',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        // Partial in Oct 2026 with TWO partial payments -> must appear ONLY ONCE
        $bPartial = Billing::factory()->create([
            'customer_id' => $custPartial->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-10',
            'amount_due' => 150000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Payment::factory()->create(['billing_id' => $bPartial->id, 'amount' => 30000, 'method' => PaymentMethod::CASH, 'recorded_by' => $admin->id]);
        Payment::factory()->create(['billing_id' => $bPartial->id, 'amount' => 20000, 'method' => PaymentMethod::TRANSFER, 'recorded_by' => $admin->id]);

        // Paid in Oct 2026 -> must NOT appear
        Billing::factory()->create([
            'customer_id' => $custPaid->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-05',
            'amount_due' => 150000,
            'status' => BillingStatus::PAID,
        ]);

        // Unpaid in Nov 2026 -> must NOT appear when period=2026-10
        Billing::factory()->create([
            'customer_id' => $custOtherMonth->id,
            'billing_period' => '2026-11-01',
            'due_date' => '2026-11-05',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        // Unpaid in Region B -> filtered out when region_id=regionA
        Billing::factory()->create([
            'customer_id' => $custOtherRegion->id,
            'billing_period' => '2026-10-01',
            'due_date' => '2026-10-05',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin);

        // 1. Export filtered by regionA & period=2026-10
        $res = $this->get('/billings/export-collection?period=2026-10&region_id='.$regionA->id);
        $res->assertStatus(200);
        $rows = $this->readXlsxRows($res->streamedContent());

        // Find header row (empty separator row 5 is skipped by default by OpenSpout Reader -> index 4)
        $this->assertSame([
            'No.',
            'Nama Pelanggan',
            'Wilayah',
            'Paket',
            'Tanggal Jatuh Tempo',
            'Tanggal Bayar',
            'Lunas?',
        ], $rows[4]);

        // Verify officer metadata exists
        $flat = implode('|', array_map(static fn ($r) => implode('|', $r), $rows));
        $this->assertStringContainsString('Petugas Penagihan', $flat);
        $this->assertStringContainsString('Tanggal Pelaksanaan', $flat);

        // Verify data rows: exactly 2 rows (Siti Aminah + Budi Santoso, no duplicate, no Paid, no Nov, no Region B)
        $dataRows = array_slice($rows, 5);
        $this->assertCount(2, $dataRows);
        $this->assertSame(['1', 'Siti Aminah', 'Selatan Rel', 'Paket 10M', '05/10/2026', '', ''], $dataRows[0]);
        $this->assertSame(['2', 'Budi Santoso', 'Selatan Rel', 'Paket 10M', '10/10/2026', '', ''], $dataRows[1]);

        // Verify NO sensitive/unwanted info (no NIK, no phone, no nominal 150000)
        $this->assertStringNotContainsString('3509091234567890', $flat);
        $this->assertStringNotContainsString('081234567899', $flat);
        $this->assertStringNotContainsString('150000', $flat);
        $this->assertStringNotContainsString('Lunas Jaya', $flat);
        $this->assertStringNotContainsString('Bulan Lain', $flat);
        $this->assertStringNotContainsString('Wilayah Lain', $flat);

        // 2. Test status=PARTIAL & search=Budi filters
        $partialRes = $this->get('/billings/export-collection?period=2026-10&status=PARTIAL&search=Budi');
        $partialRes->assertStatus(200);
        $partialRows = array_slice($this->readXlsxRows($partialRes->streamedContent()), 5);
        $this->assertCount(1, $partialRows);
        $this->assertSame('Budi Santoso', $partialRows[0][1]);

        // 3. Test status=PAID still exports 0 rows (only unpaid allowed)
        $paidRes = $this->get('/billings/export-collection?period=2026-10&status=PAID');
        $paidRes->assertStatus(200);
        $paidRows = array_slice($this->readXlsxRows($paidRes->streamedContent()), 5);
        $this->assertCount(0, $paidRows);

        Carbon::setTestNow();
    }
}
