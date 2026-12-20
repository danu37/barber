<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Queue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Queue>
 */
class QueueFactory extends Factory
{
    protected $model = Queue::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'queue_number' => sprintf('A%03d', fake()->unique()->numberBetween(1, 999)),
            'queue_date' => Carbon::today()->toDateString(),
            'status' => Queue::STATUS_WAITING,
            'access_token' => (string) Str::uuid(),
        ];
    }
}
