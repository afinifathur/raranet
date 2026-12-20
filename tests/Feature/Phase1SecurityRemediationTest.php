<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\CustomerStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Http\Controllers\PaymentController;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Region;
use App\Models\User;
use App\Services\CustomerCodeGenerator;
use App\Services\LegacyCustomerImporter;
use App\Services\PaymentService;
use Database\Seeders\UserSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Phase1SecurityRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_payment_request_is_rejected_without_creating_user_or_payment(): void
    {
        $billing = Billing::factory()->create([
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $response = $this->post(route('payments.store'), [
            'billing_id' => $billing->id,
            'amount' => 150000,
            'method' => PaymentMethod::CASH->value,
            'paid_at' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_payment_controller_aborts_with_401_if_user_is_not_authenticated(): void
    {
        $billing = Billing::factory()->create([
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        // Even if another user exists in DB, it must NOT fall back to User::first()
        User::factory()->create();

        $request = Mockery::mock(StorePaymentRequest::class);
        $request->shouldReceive('user')->once()->andReturn(null);
        $request->shouldReceive('validated')->with('billing_id')->never();

        $controller = new PaymentController(app(PaymentService::class));

        try {
            $controller->store($request);
            $this->fail('Expected HttpException(401) was not thrown.');
        } catch (HttpException $e) {
            $this->assertSame(401, $e->getStatusCode());
        }

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_authenticated_payment_records_exact_authenticated_user_not_first_user(): void
    {
        $firstUser = User::factory()->create(['role' => UserRole::OWNER]);
        $secondUser = User::factory()->create(['role' => UserRole::ADMIN]);

        $billing = Billing::factory()->create([
            'amount_due' => 120000,
            'status' => BillingStatus::UNPAID,
        ]);

        $response = $this->actingAs($secondUser)->post(route('payments.store'), [
            'billing_id' => $billing->id,
            'amount' => 120000,
            'method' => PaymentMethod::TRANSFER->value,
            'paid_at' => now()->toDateString(),
            'notes' => 'Transfer verified',
        ]);

        $response->assertRedirect();
        $payment = Payment::firstOrFail();
        $this->assertSame($secondUser->id, $payment->recorded_by);
        $this->assertNotSame($firstUser->id, $payment->recorded_by);
    }

    public function test_user_seeder_does_not_run_or_reset_passwords_in_production(): void
    {
        $owner = User::factory()->create([
            'email' => 'sohib@rara.net',
            'role' => UserRole::OWNER,
            'password' => Hash::make('super-secret-prod-password'),
        ]);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->artisan('db:seed', [
                '--class' => UserSeeder::class,
                '--force' => true,
            ])->assertExitCode(0);
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $owner->refresh();
        $this->assertTrue(Hash::check('super-secret-prod-password', $owner->password));
        $this->assertFalse(Hash::check(UserSeeder::DEFAULT_DEV_PASSWORD, $owner->password));
        $this->assertDatabaseMissing('users', ['email' => 'admin@rara.net']);
    }

    public function test_user_seeder_preserves_existing_passwords_on_rerun(): void
    {
        $owner = User::factory()->create([
            'email' => 'sohib@rara.net',
            'role' => UserRole::OWNER,
            'password' => Hash::make('custom-local-password'),
        ]);

        $this->seed(UserSeeder::class);

        $owner->refresh();
        $this->assertTrue(Hash::check('custom-local-password', $owner->password));
        $this->assertDatabaseHas('users', ['email' => 'admin@rara.net']);
    }

    public function test_legacy_reimport_preserves_operational_billing_day_and_dates(): void
    {
        $initialTsv = <<<TSV
No	Id	Wilayah	Nama	Paket	No.Hp	User	Alamat	NIK	Setatus
1	USR-0001	SELATAN REL	Unsia	110000	62895365070425	
1/1/4:4-ZTEGC674A389-Unsia
Selatan Rumah	235	
ON
TSV;

        $importer = new LegacyCustomerImporter();
        $importer->importString($initialTsv);

        $customer = Customer::where('customer_code', 'USR-0001')->firstOrFail();
        $customer->update([
            'billing_day' => 20,
            'started_at' => '2025-03-15',
            'ended_at' => '2026-08-01',
        ]);

        $updatedTsv = <<<TSV
No	Id	Wilayah	Nama	Paket	No.Hp	User	Alamat	NIK	Setatus
1	USR-0001	SELATAN REL	Unsia Baru	150000	62895365070999	
1/1/4:4-ZTEGC674A389-Unsia
Alamat Baru	3509094104760008	
ON
TSV;

        $importer->importString($updatedTsv);

        $customer->refresh();
        // Profile/master fields updated
        $this->assertSame('Unsia Baru', $customer->name);
        $this->assertSame('62895365070999', $customer->phone);
        $this->assertSame('Alamat Baru', $customer->address);
        $this->assertSame('3509094104760008', $customer->nik);
        $this->assertSame(150000.0, (float) $customer->package->price);

        // Operational fields preserved
        $this->assertSame(20, $customer->billing_day);
        $this->assertSame('2025-03-15', $customer->started_at->toDateString());
        $this->assertSame('2026-08-01', $customer->ended_at?->toDateString());
    }

    public function test_customer_code_generator_retries_on_unique_constraint_collision(): void
    {
        $region = Region::factory()->create();
        $package = Package::factory()->create();

        // Pre-seed USR-0001 so baseline max is 1
        Customer::create([
            'customer_code' => 'USR-0001',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Existing Customer',
            'phone' => '081234567890',
            'billing_day' => 5,
            'started_at' => '2026-01-01',
            'status' => CustomerStatus::ACTIVE,
        ]);

        $generator = new class extends CustomerCodeGenerator {
            public int $calls = 0;

            public function generate(int $offset = 0): string
            {
                $this->calls++;

                // Simulate a concurrent insert taking USR-0002 on the very first attempt
                if ($this->calls === 1) {
                    throw new UniqueConstraintViolationException(
                        'sqlite',
                        'insert into "customers"',
                        [],
                        new \Exception('UNIQUE constraint failed: customers.customer_code')
                    );
                }

                return parent::generate($offset);
            }
        };

        $created = $generator->createCustomer([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'name' => 'Concurrent Customer',
            'phone' => '081298765432',
            'billing_day' => 10,
            'started_at' => '2026-02-01',
            'status' => CustomerStatus::ACTIVE,
        ]);

        $this->assertSame(2, $generator->calls);
        $this->assertSame('USR-0003', $created->customer_code);
        $this->assertDatabaseHas('customers', [
            'id' => $created->id,
            'customer_code' => 'USR-0003',
        ]);
    }
}
