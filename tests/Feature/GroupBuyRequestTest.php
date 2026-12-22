<?php

namespace Tests\Feature;

use App\Http\DealRoundManager;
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
        $round = app(DealRoundManager::class)->latestRound($offer);
        $this->actingAs($buyer)->get('/offers/'.$offer->slug)->assertSee('Join Group Buy');
        $this->get('/offers/'.$offer->slug.'/join/review?quantity=3&round_id='.$round->id)->assertOk()->assertSee('1,234.56')->assertSee('3,703.68');
        $this->post('/offers/'.$offer->slug.'/join', ['round_id' => $round->id, 'quantity' => 3, 'unit_price_kobo' => 1, 'total_kobo' => 1])->assertRedirect('/buyer/dashboard#groups');
        $this->assertDatabaseHas('group_buy_requests', ['buyer_id' => $buyer->id, 'offer_id' => $offer->id, 'quantity' => 3, 'unit_price_kobo' => 123456, 'total_kobo' => 370368]);
        $this->post('/offers/'.$offer->slug.'/join', ['round_id' => $round->id, 'quantity' => 5])->assertRedirect('/buyer/dashboard#groups')->assertSessionHas('status', 'Request updated. Awaiting payment.');
        $this->get('/offers/'.$offer->slug.'/join')->assertOk();
        $this->assertDatabaseHas('group_buy_requests', ['buyer_id' => $buyer->id, 'offer_id' => $offer->id, 'quantity' => 5, 'total_kobo' => 617280]);
        $this->assertDatabaseCount('group_buy_requests', 1);
        $this->get('/buyer/dashboard')->assertSee('Awaiting Payment')->assertSee('6,172.80')->assertSee('Image unavailable')->assertSee(route('offers.image', $offer));
        $this->get('/offers/'.$offer->slug)->assertSee('0 / '.$offer->target_quantity.' funded units');
    }

    public function test_status_role_quantity_and_privacy_are_enforced(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $other = User::factory()->create(['account_type' => 'buyer']);
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $offer = Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now(), 'closes_at' => now()->addDay(), 'title' => 'Private buyer request']);
        $round = app(DealRoundManager::class)->latestRound($offer);
        $url = '/offers/'.$offer->slug.'/join';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($vendor)->post($url, ['round_id' => $round->id, 'quantity' => 1])->assertForbidden();
        foreach ([0, -1, '1.5', 'abc', 1000001] as $invalid) {
            $this->actingAs($buyer)->post($url, ['round_id' => $round->id, 'quantity' => $invalid])->assertSessionHasErrors('quantity');
        }
        $this->post($url, ['round_id' => $round->id, 'quantity' => 1])->assertRedirect();
        $this->actingAs($other)->get('/buyer/dashboard')->assertDontSee('Private buyer request');
        $this->actingAs($vendor)->post('/vendor/offers/'.$offer->slug.'/unpublish', ['confirm' => '1'])->assertRedirect();
        $offer->refresh();
        $this->actingAs($buyer)->post($url, ['round_id' => $round->id, 'quantity' => 1])->assertNotFound();
        $this->get('/buyer/dashboard')->assertSee('Private buyer request')->assertSee('Offer no longer open');
        $offer->unpublished_at = null;
        $round->update(['closes_at' => now()->subSecond()]);
        $offer->closes_at = now()->subSecond();
        $offer->save();
        $this->post($url, ['round_id' => $round->id, 'quantity' => 1])->assertNotFound();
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
