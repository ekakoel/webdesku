<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat akun super admin (developer) dengan aman di server, tanpa
 * menjalankan seeder yang juga mengisi data desa.
 */
class CreateSuperAdminCommand extends Command
{
    protected $signature = 'webdesku:create-super-admin
                            {--name= : Nama super admin}
                            {--email= : Email untuk login}';

    protected $description = 'Membuat akun super admin (developer) untuk deployment ini';

    public function handle(): int
    {
        $name = Str::squish((string) ($this->option('name') ?: $this->ask('Nama')));
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Email'))));
        $password = (string) $this->secret('Password (tidak tampil saat diketik)');
        $confirmation = (string) $this->secret('Ulangi password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->fill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $user->email_verified_at = now();
        $user->save();

        $this->info("Super admin {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
