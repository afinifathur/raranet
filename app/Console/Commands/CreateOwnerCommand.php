<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateOwnerCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'raranet:create-owner';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the first production OWNER account interactively';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::where('role', UserRole::OWNER)->exists()) {
            $this->error('Akun OWNER sudah terdaftar. Command ini hanya untuk bootstrap OWNER pertama.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama lengkap OWNER'));
        $email = strtolower(trim((string) $this->ask('Alamat email OWNER')));
        $password = (string) $this->secret('Password OWNER (minimal 8 karakter)');
        $passwordConfirmation = (string) $this->secret('Konfirmasi password OWNER');

        if (in_array($email, ['sohib@rara.net', 'admin@rara.net'], true)) {
            $this->error('Email akun development tidak diperbolehkan untuk OWNER production.');

            return self::FAILURE;
        }

        if ($password === 'password123') {
            $this->error('Password default development tidak diperbolehkan.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $owner = User::create([
            'name' => $name,
            'email' => $email,
            'role' => UserRole::OWNER,
            'password' => $password,
        ]);

        $owner->forceFill(['email_verified_at' => now()])->save();

        $this->info("Akun OWNER berhasil dibuat: {$owner->name} ({$owner->email}).");

        return self::SUCCESS;
    }
}
