<?php

namespace Tests\Feature;

use App\Http\DealRoundManager;
use App\Models\DealRound;
use App\Models\GroupBuyRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\User;
use Database\Seeders\SimulatedOrdersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SimulatedCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function requestFor(User $buyer, Offer $offer, DealRound $round, int $quantity): GroupBuyRequest
    {
        return GroupBuyRequest::create(['buyer_id' => $buyer->id, 'offer_id' => $offer->id, 'deal_round_id' => $round->id, 'quantity' => $quantity, 'unit_price_kobo' => $offer->price_kobo, 'total_kobo' => $offer->price_kobo * $quantity]);
    }

    public function test_repeat_purchase_preserves_order_and_funding_is_idempotent(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $first = $this->requestFor($buyer, $offer, $round, 2);
        $key = (string) Str::uuid();
        $order = $manager->checkout($first, $buyer, $key);
        $this->assertSame($order->id, $manager->checkout($first, $buyer, $key)->id);
        $manager->resolve($order, true);
        $manager->resolve($order, true);
        $second = $this->requestFor($buyer, $offer, $round, 3);
        $manager->resolve($manager->checkout($second, $buyer, (string) Str::uuid()), true);
        $this->assertSame(5, $round->fundedUnits());
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'quantity' => 2, 'status' => 'funded']);
    }

    public function test_late_funding_is_flagged_without_counting_units(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $order = $manager->checkout($this->requestFor($buyer, $offer, $round, 5), $buyer, (string) Str::uuid());
        $this->travel(16)->minutes();
        $other = User::factory()->create(['account_type' => 'buyer']);
        $replacement = $manager->checkout($this->requestFor($other, $offer, $round, 5), $other, (string) Str::uuid());
        $manager->resolve($order, true);
        $this->assertSame(0, $round->fundedUnits());
        $this->assertSame(5, $round->reservedUnits());
        $this->assertSame('pending', $replacement->fresh()->status);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'reconciliation']);
    }

    public function test_funding_opens_only_one_opted_in_round(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 50, 'stock_quantity' => 50]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $otherVendor = User::factory()->create(['account_type' => 'vendor']);
        $schedule = '/vendor/offers/'.$offer->slug.'/rounds/automatic';
        $this->actingAs($otherVendor)->post($schedule, ['round_id' => $round->id, 'target_quantity' => 20, 'duration_minutes' => 60, 'confirm' => '1'])->assertForbidden();
        $this->actingAs($buyer)->post($schedule, ['round_id' => $round->id, 'target_quantity' => 20, 'duration_minutes' => 60, 'confirm' => '1'])->assertForbidden();
        $this->actingAs($offer->vendor)->post('/vendor/offers/'.$offer->slug.'/rounds/automatic', ['round_id' => $round->id, 'target_quantity' => 20, 'duration_minutes' => 60, 'confirm' => '1'])->assertSessionHasNoErrors();
        $order = $manager->checkout($this->requestFor($buyer, $offer, $round, 50), $buyer, (string) Str::uuid());
        $manager->resolve($order, true);
        $manager->resolve($order, true);
        $this->assertDatabaseCount('deal_rounds', 2);
        $next = $manager->latestRound($offer);
        $this->assertSame(20, $next->target_quantity);
        $this->assertSame(0, $next->fundedUnits());
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'deal_round_id' => $round->id, 'status' => 'funded']);
        $this->assertNull($round->fresh()->next_target_quantity);
        $nextOrder = $manager->checkout($this->requestFor($buyer, $offer, $next, 20), $buyer, (string) Str::uuid());
        $manager->resolve($nextOrder, true);
        $this->assertDatabaseCount('deal_rounds', 2);
    }

    public function test_reservations_prevent_overselling_and_failure_releases_units(): void
    {
        $first = User::factory()->create(['account_type' => 'buyer']);
        $second = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $one = $manager->checkout($this->requestFor($first, $offer, $round, 5), $first, (string) Str::uuid());
        $two = $this->requestFor($second, $offer, $round, 1);
        $this->assertSame(5, $round->reservedUnits());
        try {
            $manager->checkout($two, $second, (string) Str::uuid());
            $this->fail('The final unit was already reserved.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('checkout', $exception->errors());
        }
        $manager->resolve($one, false);
        $this->assertSame(0, $round->reservedUnits());
        $this->assertSame('pending', $manager->checkout($two, $second, (string) Str::uuid())->status);
    }

    public function test_manual_restart_retains_old_orders_and_rejects_old_round_checkout(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 50, 'stock_quantity' => 50]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $oldRequest = $this->requestFor($buyer, $offer, $round, 50);
        $otherBuyer = User::factory()->create(['account_type' => 'buyer']);
        $unpaidOldRequest = $this->requestFor($otherBuyer, $offer, $round, 1);
        $order = $manager->checkout($oldRequest, $buyer, (string) Str::uuid());
        $manager->resolve($order, true);
        $vendor = $offer->vendor;
        $payload = ['round_id' => $round->id, 'target_quantity' => 20, 'closes_at' => now()->addDay()->setTimezone('Africa/Lagos')->format('Y-m-d\TH:i'), 'confirm' => '1'];
        $this->actingAs($vendor)->post('/vendor/offers/'.$offer->slug.'/rounds', $payload)->assertSessionHasNoErrors();
        $this->post('/vendor/offers/'.$offer->slug.'/rounds', $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('deal_rounds', 2);
        $this->assertSame(0, $manager->latestRound($offer)->fundedUnits());
        $this->get('/vendor/offers/'.$offer->slug)->assertOk()->assertSee('Round 2')->assertSee('0 / 20 funded units')->assertDontSee('0 / 50 funded units');
        $this->post('/vendor/offers/'.$offer->slug.'/stock', ['stock_quantity' => 50])->assertSessionHasErrors('stock_quantity');
        $this->assertSame(20, $offer->fresh()->stock_quantity);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'deal_round_id' => $round->id, 'quantity' => 50]);
        $this->actingAs($otherBuyer)->post('/offers/'.$offer->slug.'/join', ['round_id' => $round->id, 'quantity' => 1])->assertNotFound();
        $this->get('/buyer/dashboard')->assertSee('Round 1')->assertSee('Awaiting Payment')->assertDontSee(route('simulated.checkout', $unpaidOldRequest));
        $this->expectException(ValidationException::class);
        $manager->checkout($oldRequest, $buyer, (string) Str::uuid());
    }

    public function test_unpublish_is_blocked_by_pending_and_funded_orders(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $offer = Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $order = $manager->checkout($this->requestFor($buyer, $offer, $round, 1), $buyer, (string) Str::uuid());
        $url = '/vendor/offers/'.$offer->slug.'/unpublish';
        $this->actingAs($vendor)->post($url, ['confirm' => '1'])->assertSessionHasErrors('offer');
        $manager->resolve($order, true);
        $this->post($url, ['confirm' => '1'])->assertSessionHasErrors('offer');
        $this->assertNull($offer->fresh()->unpublished_at);
    }

    public function test_simulated_checkout_is_buyer_only_and_disabled_outside_local_or_testing(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $other = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $round = app(DealRoundManager::class)->latestRound($offer);
        $groupRequest = $this->requestFor($buyer, $offer, $round, 2);
        $url = '/simulation/requests/'.$groupRequest->id;
        $key = (string) Str::uuid();
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->post($url, ['checkout_key' => $key])->assertForbidden();
        $this->actingAs($buyer)->get($url)->assertOk()->assertSee('No payment will be collected');
        $this->post($url, ['checkout_key' => $key])->assertRedirect();
        $order = Order::where('checkout_key', $key)->firstOrFail();
        $this->actingAs($other)->post('/simulation/orders/'.$order->id, ['result' => 'funded'])->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);
        $this->actingAs($buyer);
        $this->app['env'] = 'production';
        $this->get($url)->assertNotFound();
        $token = Str::random(40);
        $this->withSession(['_token' => $token])->post($url, ['checkout_key' => (string) Str::uuid(), '_token' => $token])->assertNotFound();
    }

    public function test_vendor_contact_methods_are_opt_in_and_buyer_cannot_change_them(): void
    {
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now(), 'closes_at' => now()->addDay()]);
        $url = '/offers/'.$offer->slug;
        $this->get($url)->assertDontSee('tel:')->assertDontSee('wa.me/');
        $this->actingAs($buyer)->put('/profile/contact', ['contact_phone' => '+2348012345678', 'show_call' => 1])->assertForbidden();
        $this->actingAs($vendor)->put('/profile/contact', ['contact_phone' => '+2348012345678', 'show_call' => 1, 'show_whatsapp' => 1])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('tel:+2348012345678')->assertSee('wa.me/2348012345678')->assertSee('Message '.$vendor->name.' on WhatsApp');
        $this->put('/profile/contact', ['contact_phone' => '+2348012345678'])->assertSessionHasNoErrors();
        $this->get($url)->assertDontSee('tel:+2348012345678')->assertDontSee('wa.me/2348012345678');
    }

    public function test_public_progress_distinguishes_reserved_from_sold_out(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $order = $manager->checkout($this->requestFor($buyer, $offer, $round, 5), $buyer, (string) Str::uuid());
        $this->get('/offers/'.$offer->slug)->assertOk()->assertSee('Temporarily reserved')->assertDontSee('SOLD OUT');
        $this->get('/offers')->assertSee('TEMPORARILY RESERVED')->assertDontSee('SOLD OUT');
        $manager->resolve($order, true);
        $this->get('/offers/'.$offer->slug)->assertOk()->assertSee('SOLD OUT')->assertSee('5 / 5 funded units');
        $this->actingAs($buyer)->get('/offers/'.$offer->slug.'/join')->assertNotFound();
        $this->post('/offers/'.$offer->slug.'/join', ['round_id' => $round->id, 'quantity' => 1])->assertNotFound();
        $this->get('/')->assertSee('5 of 5 units funded');
        $this->get('/offers')->assertSee('5 of 5 units funded');
    }

    public function test_legacy_stock_below_target_must_be_confirmed_by_the_owner(): void
    {
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 50, 'stock_quantity' => 10]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $groupRequest = $this->requestFor($buyer, $offer, $round, 1);
        try {
            $manager->checkout($groupRequest, $buyer, (string) Str::uuid());
            $this->fail('Unconfirmed stock must not permit checkout.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('checkout', $exception->errors());
        }
        $this->actingAs($vendor)->post('/vendor/offers/'.$offer->slug.'/stock', ['stock_quantity' => 49])->assertSessionHasErrors('stock_quantity');
        $this->post('/vendor/offers/'.$offer->slug.'/stock', ['stock_quantity' => 50])->assertSessionHasNoErrors();
        $this->assertSame('pending', $manager->checkout($groupRequest, $buyer, (string) Str::uuid())->status);
    }

    public function test_buyer_can_complete_checkout_then_purchase_again_through_http(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5, 'price_kobo' => 123456]);
        $round = app(DealRoundManager::class)->latestRound($offer);
        $join = '/offers/'.$offer->slug.'/join';
        $this->actingAs($buyer)->get($join)->assertOk()->assertSee('5 units available');
        $this->get($join.'/review?quantity=2&round_id='.$round->id)->assertOk()->assertSee('2,469.12');
        $this->post($join, ['round_id' => $round->id, 'quantity' => 2])->assertRedirect('/buyer/dashboard#groups');
        $request = GroupBuyRequest::where('buyer_id', $buyer->id)->firstOrFail();
        $key = (string) Str::uuid();
        $this->get('/simulation/requests/'.$request->id)->assertOk();
        $response = $this->post('/simulation/requests/'.$request->id, ['checkout_key' => $key]);
        $order = Order::where('checkout_key', $key)->firstOrFail();
        $response->assertRedirect('/simulation/orders/'.$order->id);
        $this->post('/simulation/requests/'.$request->id, ['checkout_key' => $key])->assertRedirect('/simulation/orders/'.$order->id);
        $this->assertDatabaseCount('orders', 1);
        $this->post('/simulation/orders/'.$order->id, ['result' => 'funded'])->assertRedirect();
        $this->get($join)->assertOk()->assertSee('3 units available');
        $this->post($join, ['round_id' => $round->id, 'quantity' => 3])->assertRedirect('/buyer/dashboard#groups');
        $nextRequest = GroupBuyRequest::where('buyer_id', $buyer->id)->where('id', '!=', $request->id)->firstOrFail();
        $nextKey = (string) Str::uuid();
        $this->post('/simulation/requests/'.$nextRequest->id, ['checkout_key' => $nextKey])->assertRedirect();
        $next = Order::where('checkout_key', $nextKey)->firstOrFail();
        $this->post('/simulation/orders/'.$next->id, ['result' => 'funded'])->assertRedirect();
        $this->assertSame(5, $round->fundedUnits());
        $this->get('/buyer/dashboard')->assertSee('Order #'.$order->id)->assertSee('Order #'.$next->id)->assertSee('Round 1');
    }

    public function test_expired_round_keeps_funded_orders_but_closes_checkout(): void
    {
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $manager = app(DealRoundManager::class);
        $round = $manager->latestRound($offer);
        $order = $manager->checkout($this->requestFor($buyer, $offer, $round, 2), $buyer, (string) Str::uuid());
        $manager->resolve($order, true);
        $this->travel(2)->days();
        $this->actingAs($buyer)->get('/offers/'.$offer->slug)->assertSee('Closed')->assertDontSee('Join Group Buy');
        $this->post('/offers/'.$offer->slug.'/join', ['round_id' => $round->id, 'quantity' => 1])->assertNotFound();
        $this->get('/buyer/dashboard')->assertSee('Order #'.$order->id)->assertSee('Offer no longer open');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'funded', 'deal_round_id' => $round->id]);
    }

    public function test_opt_in_simulation_seeder_creates_consistent_related_records(): void
    {
        $this->seed(SimulatedOrdersSeeder::class);
        $attempt = PaymentAttempt::with('order.round')->firstOrFail();
        $request = GroupBuyRequest::findOrFail($attempt->order->group_buy_request_id);
        $this->assertSame($request->buyer_id, $attempt->order->buyer_id);
        $this->assertSame($request->offer_id, $attempt->order->offer_id);
        $this->assertSame($request->deal_round_id, $attempt->order->deal_round_id);
        $this->assertSame($request->total_kobo, $attempt->order->total_kobo);
        $this->assertSame(1, $attempt->order->round->reservedUnits());
    }

    public function test_simulation_seeder_is_not_available_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        app(SimulatedOrdersSeeder::class)->run();
    }
}
