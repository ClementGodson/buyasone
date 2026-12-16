<?php

namespace Database\Seeders;

use App\Models\Offer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DemoOffersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo offers may only be seeded in local or testing environments.');
        }
        $vendor = User::where('email', 'sample-vendor@buyasone.test')->first();
        if (! $vendor) {
            $vendor = new User;
            $vendor->email = 'sample-vendor@buyasone.test';
            $vendor->name = 'BuyAsOne Demo Vendor';
            $vendor->username = 'buyasone_demo_vendor';
            $vendor->account_type = 'vendor';
            $vendor->password = Str::random(64);
            $vendor->save();
        }
        if ($vendor->account_type !== 'vendor') {
            throw new RuntimeException('The demo vendor email belongs to a non-vendor account.');
        }
        foreach (config('offers') as $sample) {
            if (Offer::where('slug', $sample['slug'])->exists()) {
                continue;
            }
            $offer = new Offer;
            $offer->vendor_id = $vendor->id;
            $offer->slug = $sample['slug'];
            $offer->title = $sample['name'];
            $offer->description = 'Sample offer for local development.';
            $offer->category = $sample['category'];
            $offer->demo_image_url = $sample['image'];
            $offer->price_kobo = $sample['price'] * 100;
            $offer->original_price_kobo = $sample['original'] * 100;
            $offer->target_quantity = $sample['minimum'];
            $offer->closes_at = now()->addDays(30);
            $offer->published_at = now();
            $offer->save();
        }
    }
}
