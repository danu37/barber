<?php

namespace Database\Factories;

use App\Models\BarbershopSetting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BarbershopSetting>
 */
class BarbershopSettingFactory extends Factory
{
    protected $model = BarbershopSetting::class;

    public function definition(): array
    {
        return [
            'shop_name' => 'KuproyCut',
            'address' => 'Jl. Melati No. 12, Jakarta',
            'phone' => '081234567890',
            'opening_time' => '09:00:00',
            'closing_time' => '21:00:00',
            'qr_token' => (string) Str::uuid(),
            'is_open' => true,
        ];
    }
}
