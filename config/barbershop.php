<?php

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL', 'admin@kuproycut.test'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'defaults' => [
        'shop_name' => env('BARBERSHOP_NAME', 'KuproyCut'),
        'address' => env('BARBERSHOP_ADDRESS', 'Jl. Melati No. 12'),
        'phone' => env('BARBERSHOP_PHONE', '081234567890'),
        'opening_time' => env('BARBERSHOP_OPENING_TIME', '09:00:00'),
        'closing_time' => env('BARBERSHOP_CLOSING_TIME', '21:00:00'),
        'is_open' => (bool) env('BARBERSHOP_IS_OPEN', true),
    ],

    'estimated_minutes_per_customer' => (int) env('BARBERSHOP_ESTIMATED_MINUTES', 15),

    'min_historical_samples' => (int) env('BARBERSHOP_MIN_HISTORICAL_SAMPLES', 2),
];
