<?php

namespace Database\Factories;

use App\Models\DealRound;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupBuyRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'buyer_id' => User::factory()->state(['account_type' => 'buyer']),
            'offer_id' => Offer::factory()->state(['published_at' => now(), 'stock_quantity' => 20]),
            'deal_round_id' => fn (array $attributes) => DealRound::factory()->create(['offer_id' => $attributes['offer_id']])->id,
            'quantity' => 1,
            'unit_price_kobo' => fn (array $attributes) => Offer::findOrFail($attributes['offer_id'])->price_kobo,
            'total_kobo' => fn (array $attributes) => Offer::findOrFail($attributes['offer_id'])->price_kobo * $attributes['quantity'],
        ];
    }
}
