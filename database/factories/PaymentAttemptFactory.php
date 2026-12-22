<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentAttemptFactory extends Factory
{
    public function definition(): array
    {
        return ['order_id' => Order::factory(), 'status' => 'pending', 'expires_at' => now()->addMinutes(15)];
    }
}
