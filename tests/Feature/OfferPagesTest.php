<?php

namespace Tests\Feature;

use App\Models\Offer;
use Database\Seeders\DemoOffersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class OfferPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoOffersSeeder::class);
    }

    public function test_offer_pages_share_sample_data_and_unknown_offers_are_not_found(): void
    {
        $this->get('/')->assertOk()->assertSee('Premium Rice (50kg Bag)')->assertSee('/offers/premium-rice-50kg-bag');
        $this->get('/offers')->assertOk()->assertSee('Premium Rice (50kg Bag)')->assertSee('40,000.00');
        $this->get('/offers/premium-rice-50kg-bag')->assertOk()->assertSee('Premium Rice (50kg Bag)')->assertSee('40,000.00')->assertSee('0 / 20 funded units');
        $this->get('/offers/not-an-offer')->assertNotFound();
    }

    public function test_card_displays_prices_and_caps_funded_progress(): void
    {
        $offer = Offer::with('vendor')->firstOrFail();
        $offer->price_kobo = 55000;
        $offer->original_price_kobo = 125000;
        $offer->target_quantity = 50;
        $offer->closes_at = now()->setTimezone('UTC')->setDate(2026, 12, 20)->setTime(11, 0);
        $data = $offer->displayData();
        $data['funded_units'] = 32;
        $html = Blade::render('<x-offer-card :offer="$offer" />', ['offer' => $data]);
        $this->assertStringContainsString('56% OFF', $html);
        $this->assertStringContainsString('₦550.00', $html);
        $this->assertStringContainsString('₦1,250.00', $html);
        $this->assertStringContainsString('32 of 50 units funded', $html);
        $this->assertStringContainsString('width: 64%', $html);
        $this->assertStringContainsString('20 Dec 2026, 12:00', $html);
        $data['funded_units'] = 65;
        $html = Blade::render('<x-offer-card :offer="$offer" />', ['offer' => $data]);
        $this->assertStringContainsString('65 of 50 units funded', $html);
        $this->assertStringContainsString('Target reached', $html);
        $this->assertStringContainsString('width: 100%', $html);
        $data['original'] = null;
        $data['discount'] = null;
        $data['minimum'] = 1;
        $html = Blade::render('<x-offer-card :offer="$offer" />', ['offer' => $data]);
        $this->assertStringNotContainsString('% OFF', $html);
        $this->assertStringNotContainsString('line-through', $html);
        $this->assertStringContainsString('Min 1 unit for Group price', $html);
    }

    public function test_search_category_sort_and_empty_results(): void
    {
        $this->get('/offers?q=keyboard')->assertOk()->assertSee('Mechanical Keyboard')->assertDontSee('Premium Rice (50kg Bag)');
        $this->get('/offers?category=Food')->assertOk()->assertSee('Premium Rice (50kg Bag)')->assertDontSee('Mechanical Keyboard');
        $this->get('/offers?q=not-a-product')->assertOk()->assertSee('No offers found');
        $this->get('/offers?sort=price-low')->assertOk()->assertSeeInOrder(['Classic Sunglasses', 'Adjustable Desk Lamp', 'Premium Organic Coffee Beans']);
    }
}
