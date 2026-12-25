<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendRoutesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);
    }

    public function test_root_redirects_to_dashboard(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/dashboard');
    }

    public function test_dashboard_page_loads_successfully(): void
    {
        $region = Region::factory()->create(['name' => 'Curah Waru']);
        $package = Package::factory()->create(['price' => 100000]);
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);
        $billing = Billing::factory()->create([
            'customer_id' => $customer->id,
            'amount_due' => 100000,
        ]);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang, '.$this->admin->name);
        $response->assertSee('Pelanggan Aktif');
        $response->assertSee('Tagihan Terlambat');
    }

    public function test_customer_crud_pages_load_and_operate(): void
    {
        $region = Region::factory()->create(['name' => 'Kepanjen']);
        $package = Package::factory()->create(['name' => 'Paket Hemat', 'price' => 100000]);

        // 1. Index
        $response = $this->get('/customers');
        $response->assertStatus(200);
        $response->assertSee('Daftar Pelanggan');

        // 2. Create Page
        $response = $this->get('/customers/create');
        $response->assertStatus(200);
        $response->assertSee('Tambah Pelanggan Baru');

        // 3. Store Action
        $storeResponse = $this->post('/customers', [
            'name' => 'Siti Nurhaliza',
            'phone' => '081234567899',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 10,
            'started_at' => '2026-10-01',
        ]);
        $customer = Customer::where('name', 'Siti Nurhaliza')->first();
        $this->assertNotNull($customer);
        $storeResponse->assertRedirect(route('customers.show', $customer));

        // 4. Show Page
        $showResponse = $this->get("/customers/{$customer->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Siti Nurhaliza');
        $showResponse->assertSee($customer->customer_code);

        // 5. Edit Page
        $editResponse = $this->get("/customers/{$customer->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Edit Data Pelanggan');

        // 6. Update Action
        $updateResponse = $this->put("/customers/{$customer->id}", [
            'name' => 'Siti Nurhaliza Updated',
            'phone' => '081234567899',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 15,
            'started_at' => '2026-10-01',
        ]);
        $updateResponse->assertRedirect(route('customers.show', $customer));
        $this->assertEquals('Siti Nurhaliza Updated', $customer->fresh()->name);

        // 7. Toggle Status
        $toggleResponse = $this->patch("/customers/{$customer->id}/toggle-status");
        $toggleResponse->assertRedirect();
        $this->assertEquals(CustomerStatus::INACTIVE, $customer->fresh()->status);
    }

    public function test_billing_index_and_generate_batch_operate(): void
    {
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 150000]);
        Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);

        // Index page
        $response = $this->get('/billings');
        $response->assertStatus(200);
        $response->assertSee('Kelola Tagihan');

        // Generate batch
        $genResponse = $this->post('/billings/generate', ['period' => '2026-10']);
        $genResponse->assertRedirect();
        $this->assertEquals(1, Billing::count());

        $billing = Billing::first();
        $showResponse = $this->get("/billings/{$billing->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Rincian Tagihan');
    }

    public function test_payment_index_and_store_operate(): void
    {
        $billing = Billing::factory()->create(['amount_due' => 100000]);

        // Index
        $response = $this->get('/payments');
        $response->assertStatus(200);
        $response->assertSee('Riwayat Pembayaran');

        // Store
        $postResponse = $this->post('/payments', [
            'billing_id' => $billing->id,
            'amount' => 100000,
            'method' => 'CASH',
            'paid_at' => '2026-10-04',
            'notes' => 'Lunas di kasir',
        ]);
        $postResponse->assertRedirect();
        $this->assertEquals(1, Payment::count());
    }

    public function test_package_and_region_management_operate(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        // Packages index & store
        $response = $this->get('/packages');
        $response->assertStatus(200);
        $response->assertSee('Paket Internet');

        $this->post('/packages', [
            'name' => 'Paket Gamer 50M',
            'speed_mbps' => 50,
            'price' => 350000,
        ])->assertRedirect();
        $this->assertEquals(1, Package::where('name', 'Paket Gamer 50M')->count());

        // Regions index & store
        $response = $this->get('/regions');
        $response->assertStatus(200);
        $response->assertSee('Wilayah Operasional');

        $this->post('/regions', [
            'name' => 'Dusun Krajan',
        ])->assertRedirect();
        $this->assertEquals(1, Region::where('name', 'Dusun Krajan')->count());
    }

    public function test_reports_page_renders_all_tabs(): void
    {
        $this->get('/reports?tab=monthly')->assertStatus(200)->assertSee('Rekap Bulanan');
        $this->get('/reports?tab=daily')->assertStatus(200)->assertSee('Rekap Harian');
        $this->get('/reports?tab=region')->assertStatus(200)->assertSee('Rekap Per Wilayah');
    }
}
