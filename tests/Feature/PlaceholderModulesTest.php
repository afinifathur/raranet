<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PlaceholderModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_unauthorized_user_receives_403(): void
    {
        $this->get('/employees')->assertRedirect('/login');
        $this->get('/inventories')->assertRedirect('/login');

        $admin = User::factory()->admin()->create();
        Gate::define('dashboard.view', static fn () => false);

        $this->actingAs($admin)->get('/employees')->assertForbidden();
        $this->actingAs($admin)->get('/inventories')->assertForbidden();
    }

    public function test_owner_and_admin_can_access_employees_and_inventories_placeholders(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$owner, $admin] as $user) {
            $this->actingAs($user);

            $emp = $this->get(route('employees.index'));
            $emp->assertOk()
                ->assertSee('Karyawan')
                ->assertSee('Manajemen')
                ->assertSee('Dalam Pengembangan')
                ->assertSee('Modul Karyawan sedang dalam proses pengembangan.')
                ->assertSee('Pengelolaan data dan informasi karyawan akan tersedia pada pembaruan berikutnya.')
                ->assertSee('bg-white text-[#2563EB]');

            $inv = $this->get(route('inventories.index'));
            $inv->assertOk()
                ->assertSee('Inventaris')
                ->assertSee('Manajemen')
                ->assertSee('Dalam Pengembangan')
                ->assertSee('Modul Inventaris sedang dalam proses pengembangan.')
                ->assertSee('Pengelolaan aset, perangkat jaringan, peralatan, stok, dan identifikasi QR Code akan tersedia pada pembaruan berikutnya.')
                ->assertSee('bg-white text-[#2563EB]');
        }
    }
}
