<?php

namespace Database\Seeders;

use App\Models\BarbershopSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BarbershopSettingSeeder extends Seeder
{
    /**
     * Seed initial barbershop configuration if none exists.
     */
    public function run(): void
    {
        if (BarbershopSetting::query()->exists()) {
            return;
        }

        $defaults = config('barbershop.defaults', []);

        BarbershopSetting::query()->create([
            'shop_name' => $defaults['shop_name'] ?? 'KuproyCut',
            'address' => $defaults['address'] ?? 'Jl. Melati No. 12',
            'phone' => $defaults['phone'] ?? '081234567890',
            'opening_time' => $defaults['opening_time'] ?? '09:00:00',
            'closing_time' => $defaults['closing_time'] ?? '21:00:00',
            'qr_token' => (string) Str::uuid(),
            'is_open' => (bool) ($defaults['is_open'] ?? true),
        ]);
    }
}
