<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupBuyRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_reviews_and_submits_one_unpaid_request_without_changing_progress(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'price_kobo' => 123456]);
        $this->actingAs($buyer)->get('/offers/'.$offer->slug)->assertSee('Join Group Buy');
        $this->get('/offers/'.$offer->slug.'/join/review?quantity=3')->assertOk()->assertSee('1,234.56')->assertSee('3,703.68');
        $this->post('/offers/'.$offer->slug.'/join', ['quantity' => 3, 'unit_price_kobo' => 1, 'total_kobo' => 1])->assertRedirect('/buyer/dashboard#groups');
        $this->assertDatabaseHas('group_buy_requests', ['buyer_id' => $buyer->id, 'offer_id' => $offer->id, 'quantity' => 3, 'unit_price_kobo' => 123456, 'total_kobo' => 370368]);
        $this->post('/offers/'.$offer->slug.'/join', ['quantity' => 5])->assertRedirect('/buyer/dashboard#groups')->assertSessionHas('status', 'You already have a request for this offer; it has not changed.');
        $this->get('/offers/'.$offer->slug.'/join')->assertRedirect('/buyer/dashboard#groups');
        $this->assertDatabaseCount('group_buy_requests', 1);
        $this->get('/buyer/dashboard')->assertSee('Awaiting Payment')->assertSee('3,703.68');
        $this->get('/offers/'.$offer->slug)->assertSee('0 / '.$offer->target_quantity.' funded units');
    }

    public function test_status_role_quantity_and_privacy_are_enforced(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $other = User::factory()->create(['account_type' => 'buyer']);
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $offer = Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now(), 'closes_at' => now()->addDay(), 'title' => 'Private buyer request']);
        $url = '/offers/'.$offer->slug.'/join';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($vendor)->post($url, ['quantity' => 1])->assertForbidden();
        foreach ([0, -1, '1.5', 'abc', 1000001] as $invalid) {
            $this->actingAs($buyer)->post($url, ['quantity' => $invalid])->assertSessionHasErrors('quantity');
        }
        $this->post($url, ['quantity' => 1])->assertRedirect();
        $this->actingAs($other)->get('/buyer/dashboard')->assertDontSee('Private buyer request');
        $this->actingAs($vendor)->post('/vendor/offers/'.$offer->slug.'/unpublish', ['confirm' => '1'])->assertRedirect();
        $offer->refresh();
        $this->actingAs($buyer)->post($url, ['quantity' => 1])->assertNotFound();
        $this->get('/buyer/dashboard')->assertSee('Private buyer request')->assertSee('Offer no longer open');
        $offer->unpublished_at = null;
        $offer->closes_at = now()->subSecond();
        $offer->save();
        $this->post($url, ['quantity' => 1])->assertNotFound();
        $this->get('/buyer/dashboard')->assertSee('Offer no longer open');
        $this->assertDatabaseCount('group_buy_requests', 1);
    }

    public function test_guest_sign_in_returns_to_the_offer(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer', 'username' => 'testbuyer', 'password' => 'password123']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay()]);
        $this->get('/offers/'.$offer->slug.'/join')->assertRedirect('/login');
        $this->post('/login', ['login' => 'testbuyer', 'password' => 'password123'])->assertRedirect('/offers/'.$offer->slug);
        $this->assertAuthenticatedAs($buyer);
    }
}
