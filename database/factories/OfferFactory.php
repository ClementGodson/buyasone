<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OfferFactory extends Factory
{
    public function definition(): array
    {
        return ['vendor_id' => User::factory()->state(['account_type' => 'vendor']), 'slug' => Str::uuid()->toString(), 'title' => fake()->words(3, true), 'description' => fake()->sentence(), 'category' => 'Food', 'image_path' => 'offers/test.png', 'price_kobo' => 125000, 'target_quantity' => 20, 'closes_at' => now()->addDays(7)];
    }
}
