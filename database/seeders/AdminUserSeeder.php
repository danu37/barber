<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the initial admin account using environment-driven credentials.
     */
    public function run(): void
    {
        $name = (string) config('barbershop.admin.name', 'Administrator');
        $email = (string) config('barbershop.admin.email', 'admin@kuproycut.test');
        $password = config('barbershop.admin.password');

        if (empty($password)) {
            if (app()->isProduction()) {
                throw new RuntimeException('Environment variable ADMIN_PASSWORD wajib diisi pada environment production.');
            }

            $password = Str::password(20);
            $this->command?->warn("ADMIN_PASSWORD tidak diset. Password acak sementara telah dibuat untuk {$email}.");
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make((string) $password),
                'email_verified_at' => now(),
            ]
        );
    }
}
