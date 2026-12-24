<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Rara.Net');
        $response->assertSee('Masuk ke Sistem');
    }

    public function test_authenticated_user_cannot_view_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/dashboard');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@rara.net',
            'password' => Hash::make('password123'),
            'role' => UserRole::ADMIN,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@rara.net',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_owner_can_authenticate_using_seeded_credentials(): void
    {
        $this->seed(UserSeeder::class);

        $response = $this->post('/login', [
            'email' => 'sohib@rara.net',
            'password' => UserSeeder::DEFAULT_DEV_PASSWORD,
        ]);

        $owner = User::where('email', 'sohib@rara.net')->first();
        $this->assertNotNull($owner);
        $this->assertEquals(UserRole::OWNER, $owner->role);
        $this->assertTrue($owner->isOwner());
        $this->assertFalse($owner->isAdmin());
        $this->assertAuthenticatedAs($owner);
        $response->assertRedirect('/dashboard');
    }

    public function test_admin_can_authenticate_using_seeded_credentials(): void
    {
        $this->seed(UserSeeder::class);

        $response = $this->post('/login', [
            'email' => 'admin@rara.net',
            'password' => UserSeeder::DEFAULT_DEV_PASSWORD,
        ]);

        $admin = User::where('email', 'admin@rara.net')->first();
        $this->assertNotNull($admin);
        $this->assertEquals(UserRole::ADMIN, $admin->role);
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isOwner());
        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect('/dashboard');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@rara.net',
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', [
            'email' => 'admin@rara.net',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_unauthenticated_guests_are_redirected_to_login(): void
    {
        // Protected application routes
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/customers')->assertRedirect('/login');
        $this->get('/customers/create')->assertRedirect('/login');
        $this->get('/billings')->assertRedirect('/login');
        $this->get('/payments')->assertRedirect('/login');
        $this->get('/packages')->assertRedirect('/login');
        $this->get('/regions')->assertRedirect('/login');
        $this->get('/reports')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_dashboard_and_views(): void
    {
        $user = User::factory()->create([
            'name' => 'Sohib Rara',
            'role' => UserRole::OWNER,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Sohib Rara');
        $response->assertSee('Owner');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_login_screen_hides_dev_accounts_and_password_in_production(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $response = $this->get('/login');
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $response->assertStatus(200);
        $response->assertDontSee('Akun Pengembangan');
        $response->assertDontSee('sohib@rara.net');
        $response->assertDontSee('admin@rara.net');
        $response->assertDontSee('password123');
        $response->assertDontSee('fillAccount');
    }

    public function test_login_screen_displays_dev_accounts_in_local_environment(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            $response = $this->get('/login');
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $response->assertStatus(200);
        $response->assertSee('Akun Pengembangan');
        $response->assertSee('sohib@rara.net');
        $response->assertSee('admin@rara.net');
        $response->assertSee('fillAccount');
    }
}
