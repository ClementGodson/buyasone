<?php

namespace Database\Factories;

use App\Models\Offer;
use Illuminate\Database\Eloquent\Factories\Factory;

class DealRoundFactory extends Factory
{
    public function definition(): array
    {
        return ['offer_id' => Offer::factory(), 'number' => 1, 'target_quantity' => 20, 'closes_at' => now()->addDays(7)];
    }
}
