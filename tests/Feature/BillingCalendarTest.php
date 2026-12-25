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
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class BillingCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login_and_unauthorized_user_receives_403(): void
    {
        $this->get('/billing-calendar')->assertRedirect('/login');
        $this->get('/billing-calendar/day?period=2026-10&date=2026-10-10')->assertRedirect('/login');

        $admin = User::factory()->admin()->create();
        Gate::define('billings.view', static fn () => false);

        $this->actingAs($admin)->get('/billing-calendar')->assertForbidden();
        $this->actingAs($admin)->get('/billing-calendar/day?period=2026-10&date=2026-10-10')->assertForbidden();
    }

    public function test_owner_and_admin_can_access_billing_calendar_and_see_sidebar_link(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$owner, $admin] as $user) {
            $this->actingAs($user);

            $response = $this->get('/billing-calendar');
            $response->assertOk();
            $response->assertSee('Kalender Tagihan');
            $response->assertSee('Total Tagihan');
            $response->assertSee('Sudah Lunas');
            $response->assertSee('Belum Lunas');
            $response->assertSee('Terlambat');

            $dayResponse = $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-10');
            $dayResponse->assertOk()
                ->assertJsonPath('date', '2026-10-10')
                ->assertJsonPath('total_count', 0);
        }
    }

    public function test_month_navigation_displays_only_target_period_data(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create(['name' => 'Krajan']);
        $package = Package::factory()->create(['name' => 'Home 20M', 'price' => 150000]);
        $customer = Customer::factory()->create([
            'name' => 'Pelanggan Periode',
            'region_id' => $region->id,
            'package_id' => $package->id,
        ]);

        Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-10',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-11',
            'due_date' => '2026-11-12',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin);

        $novRes = $this->get('/billing-calendar?period=2026-11');
        $novRes->assertOk();
        $novRes->assertViewHas('periodInput', '2026-11');
        $novRes->assertViewHas('summary', function (array $summary): bool {
            return $summary['total'] === 1
                && $summary['open'] === 1;
        });

        $this->getJson('/billing-calendar/day?period=2026-11&date=2026-10-10')
            ->assertOk()
            ->assertJsonPath('total_count', 0);

        $this->getJson('/billing-calendar/day?period=2026-11&date=2026-11-12')
            ->assertOk()
            ->assertJsonPath('total_count', 1);
    }

    public function test_region_filter_filters_summary_calendar_cells_and_day_detail(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $regionA = Region::factory()->create(['name' => 'Krajan']);
        $regionB = Region::factory()->create(['name' => 'Bantaran']);
        $package = Package::factory()->create(['price' => 100000]);

        $custA = Customer::factory()->create(['name' => 'Warga A', 'region_id' => $regionA->id, 'package_id' => $package->id]);
        $custB = Customer::factory()->create(['name' => 'Warga B', 'region_id' => $regionB->id, 'package_id' => $package->id]);

        Billing::factory()->create([
            'customer_id' => $custA->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-20',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        Billing::factory()->create([
            'customer_id' => $custB->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-20',
            'amount_due' => 100000,
            'status' => BillingStatus::PAID,
        ]);

        $this->actingAs($admin);

        $res = $this->get('/billing-calendar?period=2026-10&region_id='.$regionA->id);
        $res->assertOk();
        $res->assertViewHas('summary', function (array $summary): bool {
            return $summary['total'] === 1
                && $summary['open'] === 1
                && $summary['paid'] === 0;
        });

        $dayRes = $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-20&region_id='.$regionA->id);
        $dayRes->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('billings.0.customer_name', 'Warga A')
            ->assertJsonPath('billings.0.region_name', 'Krajan');
    }

    public function test_status_filter_paid_unpaid_partial_and_overdue_works_consistently(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 100000]);

        $cPaid = Customer::factory()->create(['name' => 'Paid Cust', 'region_id' => $region->id, 'package_id' => $package->id]);
        $cUnpaid = Customer::factory()->create(['name' => 'Unpaid Cust', 'region_id' => $region->id, 'package_id' => $package->id]);
        $cPartial = Customer::factory()->create(['name' => 'Partial Cust', 'region_id' => $region->id, 'package_id' => $package->id]);
        $cOverdue = Customer::factory()->create(['name' => 'Overdue Cust', 'region_id' => $region->id, 'package_id' => $package->id]);

        $bPaid = Billing::factory()->create([
            'customer_id' => $cPaid->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-10',
            'amount_due' => 100000,
            'status' => BillingStatus::PAID,
        ]);
        Payment::factory()->create(['billing_id' => $bPaid->id, 'amount' => 100000, 'recorded_by' => $admin->id]);

        Billing::factory()->create([
            'customer_id' => $cUnpaid->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-20',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $bPartial = Billing::factory()->create([
            'customer_id' => $cPartial->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-20',
            'amount_due' => 100000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Payment::factory()->create(['billing_id' => $bPartial->id, 'amount' => 40000, 'recorded_by' => $admin->id]);

        Billing::factory()->create([
            'customer_id' => $cOverdue->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-10',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin);

        $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-10&status=PAID')
            ->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('billings.0.customer_name', 'Paid Cust');

        $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-20&status=UNPAID')
            ->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('billings.0.customer_name', 'Unpaid Cust');

        $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-20&status=PARTIAL')
            ->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('billings.0.customer_name', 'Partial Cust');

        $this->get('/billing-calendar?period=2026-10&status=OVERDUE')
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary['total'] === 1 && $summary['overdue'] === 1);

        $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-10&status=OVERDUE')
            ->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('billings.0.customer_name', 'Overdue Cust');
    }

    public function test_summary_cards_and_paid_past_due_date_not_counted_as_overdue(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 100000]);

        $c1 = Customer::factory()->create(['region_id' => $region->id, 'package_id' => $package->id]);
        $c2 = Customer::factory()->create(['region_id' => $region->id, 'package_id' => $package->id]);
        $c3 = Customer::factory()->create(['region_id' => $region->id, 'package_id' => $package->id]);

        // Paid even though due_date is in the past -> must NOT be counted as overdue
        Billing::factory()->create([
            'customer_id' => $c1->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-05',
            'amount_due' => 100000,
            'status' => BillingStatus::PAID,
        ]);

        // Open & past due -> open AND overdue
        Billing::factory()->create([
            'customer_id' => $c2->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-05',
            'amount_due' => 100000,
            'status' => BillingStatus::PARTIAL,
        ]);

        // Open & future -> open, NOT overdue
        Billing::factory()->create([
            'customer_id' => $c3->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-25',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin)
            ->get('/billing-calendar?period=2026-10')
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total'] === 3
                    && $summary['paid'] === 1
                    && $summary['open'] === 2
                    && $summary['overdue'] === 1;
            });
    }

    public function test_partial_payment_and_multiple_payments_do_not_double_count_billing(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create(['name' => 'Krajan']);
        $package = Package::factory()->create(['name' => 'Paket 30M', 'price' => 200000]);
        $customer = Customer::factory()->create([
            'name' => 'Multi Pay Customer',
            'customer_code' => 'RN-0099',
            'region_id' => $region->id,
            'package_id' => $package->id,
        ]);

        $billing = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-20',
            'amount_due' => 200000,
            'status' => BillingStatus::PARTIAL,
        ]);

        Payment::factory()->create([
            'billing_id' => $billing->id,
            'amount' => 50000,
            'method' => PaymentMethod::CASH,
            'recorded_by' => $admin->id,
        ]);
        Payment::factory()->create([
            'billing_id' => $billing->id,
            'amount' => 75000,
            'method' => PaymentMethod::TRANSFER,
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin);

        $this->get('/billing-calendar?period=2026-10')
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total'] === 1
                    && $summary['open'] === 1
                    && $summary['paid'] === 0;
            });

        $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-20')
            ->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('billings.0.amount_due', 200000)
            ->assertJsonPath('billings.0.paid_amount', 125000)
            ->assertJsonPath('billings.0.remaining_amount', 75000)
            ->assertJsonPath('billings.0.effective_status', 'PARTIAL');
    }

    public function test_overdue_respects_asia_jakarta_timezone_boundary(): void
    {
        // 2026-10-10 00:30:00 Asia/Jakarta == 2026-10-09 17:30:00 UTC
        // In Jakarta, today is 2026-10-10 so due_date 2026-10-09 is overdue, while 2026-10-10 is NOT overdue.
        Carbon::setTestNow(Carbon::create(2026, 10, 10, 0, 30, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 100000]);

        $cYesterday = Customer::factory()->create(['region_id' => $region->id, 'package_id' => $package->id]);
        $cToday = Customer::factory()->create(['region_id' => $region->id, 'package_id' => $package->id]);

        Billing::factory()->create([
            'customer_id' => $cYesterday->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-09',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        Billing::factory()->create([
            'customer_id' => $cToday->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-10',
            'amount_due' => 100000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin);

        $this->get('/billing-calendar?period=2026-10')
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total'] === 2
                    && $summary['open'] === 2
                    && $summary['overdue'] === 1;
            });

        $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-09')
            ->assertOk()
            ->assertJsonPath('billings.0.effective_status', 'OVERDUE');

        $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-10')
            ->assertOk()
            ->assertJsonPath('billings.0.effective_status', 'UNPAID');
    }

    public function test_day_detail_returns_only_exact_due_date_billings_and_excludes_nik(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create(['name' => 'Krajan']);
        $package = Package::factory()->create(['name' => 'Home 10M', 'price' => 120000]);

        $secretNik = '3512345678901234';
        $c1 = Customer::factory()->create([
            'name' => 'Target Date Cust',
            'customer_code' => 'RN-0101',
            'nik' => $secretNik,
            'region_id' => $region->id,
            'package_id' => $package->id,
        ]);
        $c2 = Customer::factory()->create([
            'name' => 'Other Date Cust',
            'region_id' => $region->id,
            'package_id' => $package->id,
        ]);

        Billing::factory()->create([
            'customer_id' => $c1->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-12',
            'amount_due' => 120000,
            'status' => BillingStatus::UNPAID,
        ]);

        Billing::factory()->create([
            'customer_id' => $c2->id,
            'billing_period' => '2026-10',
            'due_date' => '2026-10-13',
            'amount_due' => 120000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin);

        $response = $this->getJson('/billing-calendar/day?period=2026-10&date=2026-10-12');
        $response->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('billings.0.customer_name', 'Target Date Cust')
            ->assertJsonPath('billings.0.customer_code', 'RN-0101')
            ->assertJsonPath('billings.0.region_name', 'Krajan')
            ->assertJsonPath('billings.0.package_name', 'Home 10M')
            ->assertJsonMissing(['nik' => $secretNik]);

        $this->assertStringNotContainsString($secretNik, $response->getContent());
    }

    public function test_date_with_no_billings_returns_empty_list(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson('/billing-calendar/day?period=2026-10&date=2026-10-28')
            ->assertOk()
            ->assertJsonPath('total_count', 0)
            ->assertExactJson([
                'date' => '2026-10-28',
                'formatted_date' => 'Rabu, 28 Oktober 2026',
                'total_count' => 0,
                'wa_summary' => [
                    'contacted' => 0,
                    'uncontacted' => 0,
                ],
                'billings' => [],
            ]);
    }

    public function test_december_2026_and_january_2027_calendar_grid_alignment(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // December 2026: Dec 1 is Tuesday (index 1 in Mon-Sun). Grid starts Mon Nov 30, ends Sun Jan 3 (35 cells).
        $dec = $this->get('/billing-calendar?period=2026-12');
        $dec->assertOk();
        $dec->assertViewHas('weeks', function (array $weeks): bool {
            $flat = array_merge(...$weeks);

            return count($weeks) === 5
                && count($flat) === 35
                && $flat[0]['date'] === '2026-11-30' && $flat[0]['in_month'] === false
                && $flat[1]['date'] === '2026-12-01' && $flat[1]['in_month'] === true
                && $flat[31]['date'] === '2026-12-31' && $flat[31]['in_month'] === true
                && $flat[34]['date'] === '2027-01-03' && $flat[34]['in_month'] === false;
        });

        // January 2027: Jan 1 is Friday (index 4 in Mon-Sun). Grid starts Mon Dec 28, ends Sun Jan 31 (35 cells).
        $jan = $this->get('/billing-calendar?period=2027-01');
        $jan->assertOk();
        $jan->assertViewHas('weeks', function (array $weeks): bool {
            $flat = array_merge(...$weeks);

            return count($weeks) === 5
                && count($flat) === 35
                && $flat[0]['date'] === '2026-12-28' && $flat[0]['in_month'] === false
                && $flat[4]['date'] === '2027-01-01' && $flat[4]['in_month'] === true
                && $flat[34]['date'] === '2027-01-31' && $flat[34]['in_month'] === true;
        });
    }
}
