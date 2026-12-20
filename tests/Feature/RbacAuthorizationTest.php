<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_all_protected_routes(): void
    {
        $customer = Customer::factory()->create();
        $package = Package::factory()->create();
        $region = Region::factory()->create();
        $user = User::factory()->create();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/customers')->assertRedirect('/login');
        $this->delete("/customers/{$customer->id}")->assertRedirect('/login');
        $this->get('/billings')->assertRedirect('/login');
        $this->get('/payments')->assertRedirect('/login');
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/packages')->assertRedirect('/login');
        $this->post('/packages', [])->assertRedirect('/login');
        $this->patch("/packages/{$package->id}/toggle-status")->assertRedirect('/login');
        $this->get('/regions')->assertRedirect('/login');
        $this->put("/regions/{$region->id}", [])->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
        $this->post('/users', [])->assertRedirect('/login');
        $this->put("/users/{$user->id}", [])->assertRedirect('/login');
        $this->delete("/users/{$user->id}")->assertRedirect('/login');
    }

    public function test_owner_can_access_all_modules_and_actions(): void
    {
        $owner = User::factory()->owner()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 120000]);
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'package_id' => $package->id,
            'status' => CustomerStatus::ACTIVE,
        ]);

        $this->actingAs($owner);

        // Operational modules
        $this->get('/dashboard')->assertStatus(200)
            ->assertSee('Paket Internet')
            ->assertSee('Wilayah')
            ->assertSee('Manajemen Akun');

        $this->get('/customers')->assertStatus(200);
        $this->get("/customers/{$customer->id}")->assertStatus(200)->assertSee('Hapus Pelanggan');
        $this->get('/billings')->assertStatus(200);
        $this->post('/billings/generate', ['period' => '2026-11'])->assertRedirect();
        $billing = Billing::where('customer_id', $customer->id)->firstOrFail();

        $this->get('/payments')->assertStatus(200);
        $this->post('/payments', [
            'billing_id' => $billing->id,
            'amount' => 120000,
            'method' => PaymentMethod::CASH->value,
            'paid_at' => '2026-11-05',
        ])->assertRedirect();

        $this->get('/reports')->assertStatus(200);

        // Packages & Regions
        $this->get('/packages')->assertStatus(200);
        $this->post('/packages', [
            'name' => 'Paket Owner 100M',
            'speed_mbps' => 100,
            'price' => 500000,
        ])->assertRedirect();
        $this->patch("/packages/{$package->id}/toggle-status")->assertRedirect();

        $this->get('/regions')->assertStatus(200);
        $this->post('/regions', ['name' => 'Wilayah Owner'])->assertRedirect();

        // User management (create, update role, delete)
        $this->get('/users')->assertStatus(200);
        $this->post('/users', [
            'name' => 'Staff Baru',
            'email' => 'staff@rara.net',
            'role' => UserRole::ADMIN->value,
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect(route('users.index'));

        $staff = User::where('email', 'staff@rara.net')->firstOrFail();
        $this->put("/users/{$staff->id}", [
            'name' => 'Staff Promoted',
            'email' => 'staff@rara.net',
            'role' => UserRole::OWNER->value,
        ])->assertRedirect(route('users.index'));
        $this->assertSame(UserRole::OWNER, $staff->fresh()->role);

        $this->delete("/users/{$staff->id}")->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);

        // Delete customer
        $deletableCustomer = Customer::factory()->create();
        $this->delete("/customers/{$deletableCustomer->id}")->assertRedirect(route('customers.index'));
        $this->assertSoftDeleted('customers', ['id' => $deletableCustomer->id]);
    }

    public function test_admin_can_perform_allowed_daily_operations_and_sees_correct_ui(): void
    {
        $admin = User::factory()->admin()->create();
        $region = Region::factory()->create();
        $package = Package::factory()->create(['price' => 100000]);

        $this->actingAs($admin);

        // Dashboard visible, owner-only menus hidden
        $this->get('/dashboard')->assertStatus(200)
            ->assertSee('Pelanggan')
            ->assertSee('Tagihan')
            ->assertSee('Pembayaran')
            ->assertSee('Rekap & Laporan', false)
            ->assertDontSee('Paket Internet')
            ->assertDontSee('Manajemen Akun');

        // Customers: view, create, edit (delete hidden)
        $this->get('/customers')->assertStatus(200);
        $this->get('/customers/create')->assertStatus(200);
        $this->post('/customers', [
            'name' => 'Pelanggan Admin',
            'phone' => '081234567800',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 5,
            'started_at' => '2026-10-01',
        ])->assertRedirect();

        $customer = Customer::where('name', 'Pelanggan Admin')->firstOrFail();
        $this->get("/customers/{$customer->id}")->assertStatus(200)->assertDontSee('Hapus Pelanggan');
        $this->get("/customers/{$customer->id}/edit")->assertStatus(200);
        $this->put("/customers/{$customer->id}", [
            'name' => 'Pelanggan Admin Edited',
            'phone' => '081234567800',
            'region_id' => $region->id,
            'package_id' => $package->id,
            'billing_day' => 6,
            'started_at' => '2026-10-01',
        ])->assertRedirect();

        // Billings: view & generate
        $this->get('/billings')->assertStatus(200);
        $this->post('/billings/generate', ['period' => '2026-10'])->assertRedirect();
        $billing = Billing::where('customer_id', $customer->id)->firstOrFail();

        // Payments: view & record
        $this->get('/payments')->assertStatus(200);
        $this->post('/payments', [
            'billing_id' => $billing->id,
            'amount' => 100000,
            'method' => PaymentMethod::TRANSFER->value,
            'paid_at' => '2026-10-05',
        ])->assertRedirect();

        // Reports: all tabs
        $this->get('/reports?tab=monthly')->assertStatus(200);
        $this->get('/reports?tab=daily')->assertStatus(200);
        $this->get('/reports?tab=region')->assertStatus(200);
    }

    public function test_admin_receives_403_on_all_owner_only_routes_and_cannot_manipulate_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $targetUser = User::factory()->admin()->create(['email' => 'target@rara.net']);
        $customer = Customer::factory()->create();
        $package = Package::factory()->create(['name' => 'Paket Awal']);
        $region = Region::factory()->create(['name' => 'Wilayah Awal']);

        $this->actingAs($admin);

        // Customer delete forbidden
        $this->delete("/customers/{$customer->id}")->assertStatus(403);
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deleted_at' => null]);

        // Package management forbidden
        $this->get('/packages')->assertStatus(403);
        $this->post('/packages', [
            'name' => 'Paket Ilegal',
            'price' => 100000,
        ])->assertStatus(403);
        $this->put("/packages/{$package->id}", [
            'name' => 'Paket Diubah',
            'price' => 200000,
        ])->assertStatus(403);
        $this->patch("/packages/{$package->id}/toggle-status")->assertStatus(403);
        $this->assertSame('Paket Awal', $package->fresh()->name);

        // Region management forbidden
        $this->get('/regions')->assertStatus(403);
        $this->post('/regions', ['name' => 'Wilayah Ilegal'])->assertStatus(403);
        $this->put("/regions/{$region->id}", ['name' => 'Wilayah Diubah'])->assertStatus(403);
        $this->assertSame('Wilayah Awal', $region->fresh()->name);

        // User management & role manipulation forbidden
        $this->get('/users')->assertStatus(403);
        $this->post('/users', [
            'name' => 'Hacker',
            'email' => 'hacker@rara.net',
            'role' => UserRole::OWNER->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(403);
        $this->put("/users/{$targetUser->id}", [
            'name' => 'Escalated',
            'email' => 'target@rara.net',
            'role' => UserRole::OWNER->value,
        ])->assertStatus(403);
        $this->delete("/users/{$targetUser->id}")->assertStatus(403);

        $this->assertSame(UserRole::ADMIN, $targetUser->fresh()->role);
        $this->assertDatabaseMissing('users', ['email' => 'hacker@rara.net']);
    }
}
