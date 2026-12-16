<?php

namespace Tests\Feature;

use Database\Seeders\DemoOffersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_search_category_sort_and_empty_results(): void
    {
        $this->get('/offers?q=keyboard')->assertOk()->assertSee('Mechanical Keyboard')->assertDontSee('Premium Rice (50kg Bag)');
        $this->get('/offers?category=Food')->assertOk()->assertSee('Premium Rice (50kg Bag)')->assertDontSee('Mechanical Keyboard');
        $this->get('/offers?q=not-a-product')->assertOk()->assertSee('No offers found');
        $this->get('/offers?sort=price-low')->assertOk()->assertSeeInOrder(['Classic Sunglasses', 'Adjustable Desk Lamp', 'Premium Organic Coffee Beans']);
    }
}
