<?php

namespace Database\Factories;

use App\Models\GroupBuyRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_buy_request_id' => GroupBuyRequest::factory(),
            'offer_id' => fn (array $attributes) => GroupBuyRequest::findOrFail($attributes['group_buy_request_id'])->offer_id,
            'buyer_id' => fn (array $attributes) => GroupBuyRequest::findOrFail($attributes['group_buy_request_id'])->buyer_id,
            'deal_round_id' => fn (array $attributes) => GroupBuyRequest::findOrFail($attributes['group_buy_request_id'])->deal_round_id,
            'checkout_key' => (string) Str::uuid(),
            'quantity' => fn (array $attributes) => GroupBuyRequest::findOrFail($attributes['group_buy_request_id'])->quantity,
            'unit_price_kobo' => fn (array $attributes) => GroupBuyRequest::findOrFail($attributes['group_buy_request_id'])->unit_price_kobo,
            'total_kobo' => fn (array $attributes) => GroupBuyRequest::findOrFail($attributes['group_buy_request_id'])->total_kobo,
            'status' => 'pending',
        ];
    }
}
