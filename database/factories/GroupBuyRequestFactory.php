<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupBuyRequestFactory extends Factory
{
    public function definition(): array
    {
        return ['buyer_id' => User::factory()->state(['account_type' => 'buyer']), 'offer_id' => Offer::factory(), 'quantity' => 1, 'unit_price_kobo' => 10000, 'total_kobo' => 10000];
    }
}
