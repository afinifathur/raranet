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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class WaContactTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_new_billing_starts_as_uncontacted_belum_wa(): void
    {
        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 150000]);
        $customer = Customer::factory()->create(['region_id' => $region->id, 'package_id' => $package->id]);

        $billing = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->assertNull($billing->wa_contacted_at);
        $this->assertNull($billing->wa_contacted_by);
        $this->assertFalse($billing->isWaContacted());

        $this->actingAs($admin)
            ->get('/billings?period=2026-12')
            ->assertOk()
            ->assertSee('Belum WA');
    }

    public function test_admin_can_mark_sudah_wa_and_timestamp_and_admin_are_recorded(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 14, 25, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create(['name' => 'Admin Rara']);
        $billing = Billing::factory()->create([
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin)
            ->patch(route('billings.wa-contact', $billing), ['action' => 'mark'])
            ->assertRedirect();

        $billing->refresh();
        $this->assertNotNull($billing->wa_contacted_at);
        $this->assertSame($admin->id, $billing->wa_contacted_by);
        $this->assertSame('2026-12-10 14:25:00', $billing->wa_contacted_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));

        // Re-marking an already contacted billing does NOT overwrite original timestamp or admin
        $otherAdmin = User::factory()->admin()->create(['name' => 'Admin Dua']);
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 9, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($otherAdmin)
            ->patch(route('billings.wa-contact', $billing), ['action' => 'mark'])
            ->assertRedirect();

        $billing->refresh();
        $this->assertSame($admin->id, $billing->wa_contacted_by);
        $this->assertSame('2026-12-10 14:25:00', $billing->wa_contacted_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }

    public function test_guest_and_unauthorized_user_cannot_change_wa_status(): void
    {
        $billing = Billing::factory()->create(['billing_period' => '2026-12-01']);

        $this->patch(route('billings.wa-contact', $billing), ['action' => 'mark'])
            ->assertRedirect('/login');

        $user = User::factory()->admin()->create();
        Gate::define('billings.wa_track', static fn () => false);

        $this->actingAs($user)
            ->patch(route('billings.wa-contact', $billing), ['action' => 'mark'])
            ->assertForbidden();

        $billing->refresh();
        $this->assertNull($billing->wa_contacted_at);
    }

    public function test_wa_status_does_not_change_payment_status_or_amounts(): void
    {
        $admin = User::factory()->admin()->create();
        $billing = Billing::factory()->create([
            'billing_period' => '2026-12-01',
            'amount_due' => 200000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Payment::factory()->create([
            'billing_id' => $billing->id,
            'amount' => 50000,
            'method' => PaymentMethod::CASH,
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('billings.wa-contact', $billing), ['action' => 'mark'])
            ->assertRedirect();

        $billing->refresh();
        $this->assertSame(BillingStatus::PARTIAL, $billing->status);
        $this->assertSame(1, $billing->payments()->count());
        $this->assertEquals(50000.0, $billing->total_paid);
        $this->assertEquals(150000.0, $billing->remaining_amount);
    }

    public function test_december_wa_status_does_not_affect_january_billing(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $decBilling = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'wa_contacted_at' => Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta'),
            'wa_contacted_by' => $admin->id,
        ]);

        $janBilling = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2027-01-01',
            'due_date' => '2027-01-10',
        ]);

        $this->assertTrue($decBilling->isWaContacted());
        $this->assertFalse($janBilling->isWaContacted());
        $this->assertNull($janBilling->wa_contacted_at);
    }

    public function test_admin_can_unmark_wa_contact_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        $billing = Billing::factory()->create([
            'billing_period' => '2026-12-01',
            'wa_contacted_at' => Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta'),
            'wa_contacted_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('billings.wa-contact', $billing), ['action' => 'unmark'])
            ->assertRedirect();

        $billing->refresh();
        $this->assertNull($billing->wa_contacted_at);
        $this->assertNull($billing->wa_contacted_by);
    }

    public function test_wa_status_filter_and_summary_follow_active_filters_and_exclude_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $regionA = Region::factory()->create(['name' => 'Krajan']);
        $regionB = Region::factory()->create(['name' => 'Bantaran']);
        $package = Package::factory()->create(['price' => 100000]);

        $c1 = Customer::factory()->create(['name' => 'Alpha Contacted', 'region_id' => $regionA->id, 'package_id' => $package->id]);
        $c2 = Customer::factory()->create(['name' => 'Beta Uncontacted', 'region_id' => $regionA->id, 'package_id' => $package->id]);
        $c3 = Customer::factory()->create(['name' => 'Gamma Paid', 'region_id' => $regionA->id, 'package_id' => $package->id]);
        $c4 = Customer::factory()->create(['name' => 'Delta Region B', 'region_id' => $regionB->id, 'package_id' => $package->id]);

        // Open + Contacted (Region A)
        Billing::factory()->create([
            'customer_id' => $c1->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => BillingStatus::UNPAID,
            'wa_contacted_at' => Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta'),
            'wa_contacted_by' => $admin->id,
        ]);

        // Open + Uncontacted (Region A)
        Billing::factory()->create([
            'customer_id' => $c2->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => BillingStatus::PARTIAL,
        ]);

        // PAID + Uncontacted (Region A) -> MUST NOT enter WA reminder priority summary
        Billing::factory()->create([
            'customer_id' => $c3->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => BillingStatus::PAID,
        ]);

        // Open + Uncontacted (Region B)
        Billing::factory()->create([
            'customer_id' => $c4->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => BillingStatus::UNPAID,
        ]);

        $this->actingAs($admin);

        // Summary for Region A: 2 open (1 contacted, 1 uncontacted), Paid excluded
        $resRegionA = $this->get('/billings?period=2026-12&region_id='.$regionA->id);
        $resRegionA->assertOk()
            ->assertViewHas('waTargetCount', 2)
            ->assertViewHas('waContactedCount', 1)
            ->assertViewHas('waUncontactedCount', 1);

        // Filter wa_status=contacted
        $resContacted = $this->get('/billings?period=2026-12&region_id='.$regionA->id.'&wa_status=contacted');
        $resContacted->assertOk()
            ->assertSee('Alpha Contacted')
            ->assertDontSee('Beta Uncontacted');

        // Filter wa_status=uncontacted (excludes PAID Gamma Paid)
        $resUncontacted = $this->get('/billings?period=2026-12&region_id='.$regionA->id.'&wa_status=uncontacted');
        $resUncontacted->assertOk()
            ->assertSee('Beta Uncontacted')
            ->assertDontSee('Alpha Contacted')
            ->assertDontSee('Gamma Paid');
    }

    public function test_badges_and_action_buttons_are_mutually_exclusive_and_reload_persists_counters(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 15, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create(['name' => 'Admin Budi']);
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 110000]);

        $cOpen = Customer::factory()->create(['name' => 'Pelanggan Open', 'region_id' => $region->id, 'package_id' => $package->id]);
        $cPaid = Customer::factory()->create(['name' => 'Unsia Paid', 'region_id' => $region->id, 'package_id' => $package->id]);

        $openBilling = Billing::factory()->create([
            'customer_id' => $cOpen->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'amount_due' => 110000,
            'status' => BillingStatus::UNPAID,
        ]);

        // Paid billing (like Unsia) -> remaining = 0, excluded from WA priority
        $paidBilling = Billing::factory()->create([
            'customer_id' => $cPaid->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-04',
            'amount_due' => 110000,
            'status' => BillingStatus::PAID,
        ]);
        Payment::factory()->create([
            'billing_id' => $paidBilling->id,
            'amount' => 110000,
            'method' => PaymentMethod::CASH,
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin);

        // Before marking: open billing shows Belum WA + open-whatsapp form, no separate Tandai Sudah WA button
        $before = $this->get('/billings?period=2026-12');
        $before->assertOk()
            ->assertViewHas('waTargetCount', 1)
            ->assertViewHas('waContactedCount', 0)
            ->assertViewHas('waUncontactedCount', 1)
            ->assertSee('open-whatsapp')
            ->assertSee('Lunas (Tanpa WA)')
            ->assertDontSee('Tandai Sudah WA');

        // One-click open WhatsApp marks billing and redirects to wa.me
        $openRes = $this->post(route('billings.open-whatsapp', $openBilling));
        $openRes->assertRedirect();
        $location = (string) $openRes->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/62', $location);
        $this->assertStringContainsString(rawurlencode('Pelanggan Open'), $location);
        $this->assertStringContainsString(rawurlencode('Rp 110.000'), $location);

        // Reload page: counter persists and action switches to Batalkan
        $after = $this->get('/billings?period=2026-12');
        $after->assertOk()
            ->assertViewHas('waTargetCount', 1)
            ->assertViewHas('waContactedCount', 1)
            ->assertViewHas('waUncontactedCount', 0)
            ->assertSee('Admin Budi')
            ->assertSee('Batalkan')
            ->assertSee('open-whatsapp');
    }

    public function test_open_whatsapp_does_not_overwrite_first_contact_and_blocks_paid_or_unauthorized(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta'));

        $admin1 = User::factory()->admin()->create(['name' => 'Admin Pertama']);
        $admin2 = User::factory()->admin()->create(['name' => 'Admin Kedua']);

        $customer = Customer::factory()->create(['name' => 'Pelanggan Setia', 'phone' => '081298765432']);
        $openBilling = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'amount_due' => 150000,
            'status' => BillingStatus::UNPAID,
        ]);

        $paidBilling = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-11-01',
            'due_date' => '2026-11-10',
            'amount_due' => 150000,
            'status' => BillingStatus::PAID,
        ]);

        // Guest & unauthorized cannot call open-whatsapp
        $this->post(route('billings.open-whatsapp', $openBilling))->assertRedirect('/login');

        Gate::define('billings.wa_track', static fn () => false);
        $this->actingAs($admin1)
            ->post(route('billings.open-whatsapp', $openBilling))
            ->assertForbidden();
        $this->assertNull($openBilling->fresh()->wa_contacted_at);

        // Restore Gate
        Gate::define('billings.wa_track', static fn () => true);

        // PAID billing cannot be marked as reminder contact
        $paidRes = $this->actingAs($admin1)
            ->post(route('billings.open-whatsapp', $paidBilling));
        $paidRes->assertSessionHas('error');
        $this->assertNull($paidBilling->fresh()->wa_contacted_at);

        // First open by admin1 records timestamp and admin1
        $this->actingAs($admin1)
            ->post(route('billings.open-whatsapp', $openBilling))
            ->assertRedirect();

        $openBilling->refresh();
        $this->assertSame($admin1->id, $openBilling->wa_contacted_by);
        $this->assertSame('2026-12-10 09:00:00', $openBilling->wa_contacted_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));

        // Re-opening later by admin2 still opens WhatsApp without overwriting first timestamp or admin
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 14, 30, 0, 'Asia/Jakarta'));
        $reopenRes = $this->actingAs($admin2)
            ->post(route('billings.open-whatsapp', $openBilling));
        $reopenRes->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/6281298765432?text=', (string) $reopenRes->headers->get('Location'));

        $openBilling->refresh();
        $this->assertSame($admin1->id, $openBilling->wa_contacted_by);
        $this->assertSame('2026-12-10 09:00:00', $openBilling->wa_contacted_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }

    public function test_zero_remaining_billing_is_excluded_from_wa_priority_even_with_multiple_partial_payments(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['name' => 'Multi Pay Lunas']);

        // Even if status wasn't updated to PAID, actual payments equal amount_due -> remaining = 0
        $billing = Billing::factory()->create([
            'customer_id' => $customer->id,
            'billing_period' => '2026-12-01',
            'due_date' => '2026-12-10',
            'amount_due' => 150000,
            'status' => BillingStatus::PARTIAL,
        ]);
        Payment::factory()->create(['billing_id' => $billing->id, 'amount' => 100000, 'recorded_by' => $admin->id]);
        Payment::factory()->create(['billing_id' => $billing->id, 'amount' => 50000, 'recorded_by' => $admin->id]);

        $this->actingAs($admin)
            ->get('/billings?period=2026-12')
            ->assertOk()
            ->assertViewHas('waTargetCount', 0)
            ->assertViewHas('waContactedCount', 0)
            ->assertViewHas('waUncontactedCount', 0);
    }

    public function test_calendar_day_detail_includes_wa_status_without_n_plus_one_queries(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Kalender']);
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 100000]);

        for ($i = 1; $i <= 5; $i++) {
            $customer = Customer::factory()->create([
                'name' => sprintf('Pelanggan %02d', $i),
                'region_id' => $region->id,
                'package_id' => $package->id,
            ]);
            Billing::factory()->create([
                'customer_id' => $customer->id,
                'billing_period' => '2026-12-01',
                'due_date' => '2026-12-15',
                'status' => BillingStatus::UNPAID,
                'wa_contacted_at' => $i <= 2 ? Carbon::create(2026, 12, 15, 8, 0, 0, 'Asia/Jakarta') : null,
                'wa_contacted_by' => $i <= 2 ? $admin->id : null,
            ]);
        }

        $this->actingAs($admin);

        DB::enableQueryLog();
        $response = $this->getJson('/billing-calendar/day?period=2026-12&date=2026-12-15');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk()
            ->assertJsonPath('total_count', 5)
            ->assertJsonPath('wa_summary.contacted', 2)
            ->assertJsonPath('wa_summary.uncontacted', 3)
            ->assertJsonPath('billings.0.wa_contacted', true)
            ->assertJsonPath('billings.0.wa_contacted_by_name', 'Admin Kalender');

        // Should not run per-billing queries (only auth user + single day query)
        $this->assertLessThanOrEqual(4, count($queries));
    }
}
