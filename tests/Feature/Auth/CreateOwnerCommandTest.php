<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_bootstrap_first_owner_account_interactively(): void
    {
        $this->artisan('raranet:create-owner')
            ->expectsQuestion('Nama lengkap OWNER', 'Pemilik RaraNet')
            ->expectsQuestion('Alamat email OWNER', 'owner@example.com')
            ->expectsQuestion('Password OWNER (minimal 8 karakter)', 'Str0ng!OwnerPass')
            ->expectsQuestion('Konfirmasi password OWNER', 'Str0ng!OwnerPass')
            ->expectsOutputToContain('Akun OWNER berhasil dibuat: Pemilik RaraNet (owner@example.com).')
            ->assertExitCode(0)
            ->run();

        $this->assertDatabaseHas('users', ['email' => 'owner@example.com']);
        $owner = User::where('email', 'owner@example.com')->first();
        $this->assertNotNull($owner);
        $this->assertSame('Pemilik RaraNet', $owner->name);
        $this->assertSame(UserRole::OWNER, $owner->role);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertTrue(Hash::check('Str0ng!OwnerPass', $owner->password));
        $this->assertNotSame('Str0ng!OwnerPass', $owner->password);
    }

    public function test_refuses_to_create_duplicate_owner_when_owner_already_exists(): void
    {
        $existing = User::factory()->owner()->create([
            'email' => 'existing-owner@example.com',
        ]);

        $this->artisan('raranet:create-owner')
            ->expectsOutputToContain('Akun OWNER sudah terdaftar.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($existing->id, User::first()->id);
    }

    public function test_fails_when_password_confirmation_does_not_match(): void
    {
        $this->artisan('raranet:create-owner')
            ->expectsQuestion('Nama lengkap OWNER', 'Pemilik RaraNet')
            ->expectsQuestion('Alamat email OWNER', 'owner@example.com')
            ->expectsQuestion('Password OWNER (minimal 8 karakter)', 'Str0ng!OwnerPass')
            ->expectsQuestion('Konfirmasi password OWNER', 'DifferentPass123')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_fails_when_password_is_too_short(): void
    {
        $this->artisan('raranet:create-owner')
            ->expectsQuestion('Nama lengkap OWNER', 'Pemilik RaraNet')
            ->expectsQuestion('Alamat email OWNER', 'owner@example.com')
            ->expectsQuestion('Password OWNER (minimal 8 karakter)', 'short')
            ->expectsQuestion('Konfirmasi password OWNER', 'short')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_fails_when_email_is_already_taken_by_non_owner(): void
    {
        User::factory()->admin()->create([
            'email' => 'staff@example.com',
        ]);

        $this->artisan('raranet:create-owner')
            ->expectsQuestion('Nama lengkap OWNER', 'Pemilik RaraNet')
            ->expectsQuestion('Alamat email OWNER', 'staff@example.com')
            ->expectsQuestion('Password OWNER (minimal 8 karakter)', 'Str0ng!OwnerPass')
            ->expectsQuestion('Konfirmasi password OWNER', 'Str0ng!OwnerPass')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_rejects_development_email_and_default_password(): void
    {
        $this->artisan('raranet:create-owner')
            ->expectsQuestion('Nama lengkap OWNER', 'Sohib Dev')
            ->expectsQuestion('Alamat email OWNER', 'sohib@rara.net')
            ->expectsQuestion('Password OWNER (minimal 8 karakter)', 'Str0ng!OwnerPass')
            ->expectsQuestion('Konfirmasi password OWNER', 'Str0ng!OwnerPass')
            ->expectsOutputToContain('Email akun development tidak diperbolehkan')
            ->assertExitCode(1);

        $this->artisan('raranet:create-owner')
            ->expectsQuestion('Nama lengkap OWNER', 'Pemilik RaraNet')
            ->expectsQuestion('Alamat email OWNER', 'owner@example.com')
            ->expectsQuestion('Password OWNER (minimal 8 karakter)', 'password123')
            ->expectsQuestion('Konfirmasi password OWNER', 'password123')
            ->expectsOutputToContain('Password default development tidak diperbolehkan')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }
}
