<?php

namespace Tests\Feature;

use App\Models\GroupBuyRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorOfferTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_contact_preferences_save_and_control_public_icons(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $vendor->contact_phone = '+2348012345678';
        $vendor->save();

        $this->actingAs($vendor)->get('/vendor/offers/create')->assertOk()->assertSee('Buyer enquiries')->assertSee('Show Call button')->assertSee('Show WhatsApp button')->assertSee(route('profile.edit'));
        $this->post('/vendor/offers', array_merge($this->data(), ['update_enquiry_preferences' => 1, 'show_call' => 1, 'show_whatsapp' => 1]))->assertSessionHasNoErrors();
        $offer = Offer::firstOrFail();
        $this->assertTrue((bool) $vendor->fresh()->show_call);
        $this->assertTrue((bool) $vendor->fresh()->show_whatsapp);
        $this->get('/vendor/offers/'.$offer->slug.'/edit')->assertOk()->assertSee('Buyer enquiries')->assertSee('Show Call button')->assertSee('Show WhatsApp button');
        $this->put('/vendor/offers/'.$offer->slug, array_merge($this->data(), ['image' => null, 'update_enquiry_preferences' => 1, 'show_call' => 0, 'show_whatsapp' => 1]))->assertSessionHasNoErrors();
        $this->assertFalse((bool) $vendor->fresh()->show_call);
        $this->assertTrue((bool) $vendor->fresh()->show_whatsapp);
        $this->post('/vendor/offers/'.$offer->slug.'/publish')->assertSessionHasNoErrors();
        $this->get('/offers/'.$offer->slug)->assertDontSee('tel:+2348012345678')->assertSee('wa.me/2348012345678');
        $this->post('/vendor/offers', array_merge($this->data(), ['update_enquiry_preferences' => 1, 'show_call' => 1, 'show_whatsapp' => 0]))->assertSessionHasNoErrors();
        $this->get('/offers/'.$offer->slug)->assertSee('tel:+2348012345678')->assertDontSee('wa.me/2348012345678');

        $vendor->contact_phone = 'invalid';
        $vendor->show_call = true;
        $vendor->save();
        $this->get('/offers/'.$offer->slug)->assertDontSee('tel:')->assertDontSee('wa.me/');
    }

    public function test_listing_rejects_enabling_contact_without_valid_profile_number(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $this->actingAs($vendor)->post('/vendor/offers', array_merge($this->data(), ['update_enquiry_preferences' => 1, 'show_call' => 1]))->assertSessionHasErrors('contact_phone');
        $this->assertDatabaseCount('offers', 0);
    }

    public function test_separate_signed_in_buyer_can_join_vendor_published_offer_and_checkout(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor', 'username' => 'vendor_flow']);
        $buyer = User::factory()->create(['account_type' => 'buyer', 'username' => 'buyer_flow']);
        $this->post('/login', ['login' => $vendor->username, 'password' => 'password'])->assertRedirect('/');
        $this->post('/vendor/offers', array_merge($this->data(), ['target_quantity' => 5]))->assertSessionHasNoErrors();
        $offer = Offer::firstOrFail();
        $this->post('/vendor/offers/'.$offer->slug.'/publish')->assertSessionHasNoErrors();
        $join = '/offers/'.$offer->slug.'/join';
        $this->get($join)->assertForbidden();
        $this->post('/logout');
        $this->post('/login', ['login' => $buyer->username, 'password' => 'password'])->assertRedirect('/');
        $this->get($join)->assertOk()->assertSee('5 units available');
        $round = $offer->fresh()->currentRound;
        $this->get($join.'/review?quantity=1&round_id='.$round->id)->assertOk();
        $this->post($join, ['round_id' => $round->id, 'quantity' => 1])->assertRedirect('/buyer/dashboard#groups');
        $request = GroupBuyRequest::where('buyer_id', $buyer->id)->firstOrFail();
        $this->get('/simulation/requests/'.$request->id)->assertOk();
        $key = (string) Str::uuid();
        $this->post('/simulation/requests/'.$request->id, ['checkout_key' => $key])->assertRedirect();
        $order = Order::where('checkout_key', $key)->firstOrFail();
        $this->post('/simulation/orders/'.$order->id, ['result' => 'funded'])->assertRedirect();
        $this->assertSame('funded', $order->fresh()->status);
        $this->assertSame(1, $round->fundedUnits());
    }

    public function test_vendor_can_confirm_stock_once_without_changing_published_terms(): void
    {
        $owner = User::factory()->create(['account_type' => 'vendor']);
        $other = User::factory()->create(['account_type' => 'vendor']);
        $offer = Offer::factory()->create(['vendor_id' => $owner->id, 'published_at' => now(), 'stock_quantity' => null]);
        $url = '/vendor/offers/'.$offer->slug.'/stock';
        $price = $offer->price_kobo;
        $target = $offer->target_quantity;
        $deadline = $offer->closes_at->toISOString();

        $this->actingAs($other)->post($url, ['stock_quantity' => 10])->assertForbidden();
        $this->actingAs($owner)->post($url, ['stock_quantity' => 0])->assertSessionHasErrors('stock_quantity');
        $this->post($url, ['stock_quantity' => 50, 'price_kobo' => 1, 'target_quantity' => 1])->assertSessionHasNoErrors();
        $offer->refresh();
        $this->assertSame(50, $offer->stock_quantity);
        $this->assertSame($price, $offer->price_kobo);
        $this->assertSame($target, $offer->target_quantity);
        $this->assertSame($deadline, $offer->closes_at->toISOString());
        $this->post($url, ['stock_quantity' => 60])->assertSessionHasErrors('stock_quantity');
        $this->assertSame(50, $offer->fresh()->stock_quantity);
    }

    private function data(): array
    {
        return ['title' => 'Fresh Rice', 'description' => 'A bag of rice.', 'category' => 'Food', 'price' => '1234.56', 'target_quantity' => 25, 'closes_at' => now()->addDays(3)->setTimezone('Africa/Lagos')->format('Y-m-d\TH:i'), 'image' => UploadedFile::fake()->image('rice.jpg')];
    }

    public function test_vendor_creates_previews_edits_and_publishes_own_draft(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $this->actingAs($vendor)->post('/vendor/offers', $this->data())->assertSessionHasNoErrors();
        $offer = Offer::firstOrFail();
        $this->assertSame(123456, $offer->price_kobo);
        $this->assertNull($offer->published_at);
        $this->get('/vendor/offers/'.$offer->slug)->assertOk()->assertSee('Only you can see this');
        $this->get('/offers/'.$offer->slug)->assertNotFound();
        $this->get('/offers')->assertDontSee('Fresh Rice');
        $this->put('/vendor/offers/'.$offer->slug, array_merge($this->data(), ['title' => 'Updated Rice', 'image' => null]))->assertSessionHasNoErrors();
        $this->post('/vendor/offers/'.$offer->slug.'/publish')->assertSessionHasNoErrors();
        $this->assertNotNull($offer->fresh()->published_at);
        $this->get('/offers')->assertOk()->assertSee('Updated Rice');
        $this->get('/offers/'.$offer->slug)->assertOk()->assertSee('0 / 25 funded units');
        $this->get('/vendor/offers/'.$offer->slug.'/edit')->assertForbidden();
        $this->put('/vendor/offers/'.$offer->slug, $this->data())->assertForbidden();
    }

    public function test_image_errors_are_visible_and_edit_without_replacement_keeps_existing_image(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $this->actingAs($vendor)->from('/vendor/offers/create')->followingRedirects()->post('/vendor/offers', array_merge($this->data(), ['image' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain')]))->assertSee('id="image-error"', false)->assertSee('aria-invalid="true"', false);
        $this->post('/vendor/offers', $this->data())->assertSessionHasNoErrors();
        $offer = Offer::firstOrFail();
        $original = $offer->image_path;
        Storage::disk('local')->assertExists($original);
        $this->put('/vendor/offers/'.$offer->slug, array_merge($this->data(), ['image' => null]))->assertSessionHasNoErrors();
        $this->assertSame($original, $offer->fresh()->image_path);
        Storage::disk('local')->assertExists($original);
        $this->put('/vendor/offers/'.$offer->slug, $this->data())->assertSessionHasNoErrors();
        $this->assertNotSame($original, $offer->fresh()->image_path);
        Storage::disk('local')->assertExists($offer->fresh()->image_path);
    }

    public function test_original_price_is_optional_and_must_exceed_group_price(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $this->actingAs($vendor)->post('/vendor/offers', array_merge($this->data(), ['original_price' => '1234.56']))->assertSessionHasErrors('original_price');
        $this->post('/vendor/offers', array_merge($this->data(), ['original_price' => '999.99']))->assertSessionHasErrors('original_price');
        $this->post('/vendor/offers', array_merge($this->data(), ['original_price' => '2000.999']))->assertSessionHasErrors('original_price');
        $this->post('/vendor/offers', array_merge($this->data(), ['original_price' => '2000.01']))->assertSessionHasNoErrors();
        $offer = Offer::firstOrFail();
        $this->assertSame(200001, $offer->original_price_kobo);
        $this->get('/vendor/offers/'.$offer->slug.'/edit')->assertOk()->assertSee('name="original_price"', false)->assertSee('value="2000.01"', false);
        $this->put('/vendor/offers/'.$offer->slug, array_merge($this->data(), ['original_price' => '2500.50', 'image' => null]))->assertSessionHasNoErrors();
        $this->assertSame(250050, $offer->fresh()->original_price_kobo);
        $this->get('/vendor/offers/'.$offer->slug.'/edit')->assertSee('value="2500.50"', false);
        $this->put('/vendor/offers/'.$offer->slug, array_merge($this->data(), ['price' => '2500.50', 'image' => null]))->assertSessionHasErrors('original_price');
        $this->put('/vendor/offers/'.$offer->slug, array_merge($this->data(), ['original_price' => '', 'image' => null]))->assertSessionHasNoErrors();
        $this->assertNull($offer->fresh()->original_price_kobo);
    }

    public function test_drafts_and_private_images_are_restricted_to_vendor_owner(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['account_type' => 'vendor']);
        $other = User::factory()->create(['account_type' => 'vendor']);
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['vendor_id' => $owner->id]);
        Storage::disk('local')->put($offer->image_path, 'private image');
        $this->get('/offers/'.$offer->slug)->assertNotFound();
        $this->get('/offers/'.$offer->slug.'/image')->assertNotFound();
        $this->actingAs($other)->get('/vendor/offers/'.$offer->slug)->assertForbidden();
        $this->actingAs($other)->get('/vendor/offers/'.$offer->slug.'/edit')->assertForbidden();
        $this->actingAs($other)->post('/vendor/offers/'.$offer->slug.'/publish')->assertForbidden();
        $this->actingAs($other)->get('/offers/'.$offer->slug.'/image')->assertNotFound();
        $this->actingAs($buyer)->get('/vendor/offers/create')->assertForbidden();
        $this->actingAs($buyer)->post('/vendor/offers', $this->data())->assertForbidden();
        $this->actingAs($owner)->get('/offers/'.$offer->slug.'/image')->assertOk();
    }

    public function test_owner_can_confirm_unpublish_without_exposing_or_unlocking_the_offer(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['account_type' => 'vendor']);
        $other = User::factory()->create(['account_type' => 'vendor']);
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $this->actingAs($owner)->post('/vendor/offers', $this->data())->assertSessionHasNoErrors();
        $offer = Offer::firstOrFail();
        $url = '/vendor/offers/'.$offer->slug;
        $this->post($url.'/unpublish', ['confirm' => '1'])->assertForbidden();
        $this->post($url.'/publish')->assertSessionHasNoErrors();
        $publishedAt = $offer->fresh()->published_at->toISOString();
        $this->get('/')->assertSee('Fresh Rice');
        $this->get('/offers')->assertSee('Fresh Rice');
        $this->get('/offers/'.$offer->slug)->assertOk();
        $this->get('/offers/'.$offer->slug.'/image')->assertOk();
        $this->actingAs($other)->post($url.'/unpublish', ['confirm' => '1'])->assertForbidden();
        $this->actingAs($buyer)->post($url.'/unpublish', ['confirm' => '1'])->assertForbidden();
        $this->actingAs($owner)->post($url.'/unpublish')->assertSessionHasErrors('confirm');
        $this->assertNull($offer->fresh()->unpublished_at);
        $this->post($url.'/unpublish', ['confirm' => '1'])->assertRedirect($url);
        $offer->refresh();
        $this->assertNotNull($offer->unpublished_at);
        $this->assertSame($publishedAt, $offer->published_at->toISOString());
        $this->get('/vendor/offers')->assertSee('Unpublished');
        $this->get($url)->assertOk()->assertSee('Unpublished')->assertSee('republishing is not available');
        $this->get('/offers/'.$offer->slug.'/image')->assertOk();
        $this->get($url.'/edit')->assertForbidden();
        $this->put($url, $this->data())->assertForbidden();
        $this->post($url.'/publish')->assertForbidden();
        $this->post($url.'/unpublish', ['confirm' => '1'])->assertForbidden();
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->get('/offers/'.$offer->slug.'/image')->assertNotFound();
        auth()->logout();
        $this->get('/')->assertDontSee('Fresh Rice');
        $this->get('/offers')->assertDontSee('Fresh Rice');
        $this->get('/offers/'.$offer->slug)->assertNotFound();
        $this->get('/offers/'.$offer->slug.'/image')->assertNotFound();
        $this->post($url.'/unpublish', ['confirm' => '1'])->assertRedirect('/login');
    }

    public function test_vendor_listing_total_counts_all_owned_states_and_ignores_other_vendors(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $other = User::factory()->create(['account_type' => 'vendor']);
        Offer::factory()->create(['vendor_id' => $other->id]);

        $this->actingAs($vendor)->get('/vendor/dashboard')->assertOk()->assertViewHas('listingCount', 0)->assertSeeInOrder(['Total Listings', '>0</p>'], false);
        $this->post('/vendor/offers', $this->data())->assertSessionHasNoErrors();
        $offer = Offer::where('vendor_id', $vendor->id)->firstOrFail();
        $this->get('/vendor/dashboard')->assertViewHas('listingCount', 1)->assertSeeInOrder(['Total Listings', '>1</p>'], false);
        $this->post('/vendor/offers/'.$offer->slug.'/publish')->assertSessionHasNoErrors();
        $this->get('/vendor/dashboard')->assertViewHas('listingCount', 1);
        $this->post('/vendor/offers/'.$offer->slug.'/unpublish', ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->get('/vendor/dashboard')->assertViewHas('listingCount', 1);
        Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now()->subDays(2), 'closes_at' => now()->subDay()]);
        Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now(), 'closes_at' => now()->addDay()]);
        $this->get('/vendor/dashboard')->assertViewHas('listingCount', 3)->assertSeeInOrder(['Total Listings', '>3</p>'], false);
        $this->actingAs($other)->get('/vendor/dashboard')->assertViewHas('listingCount', 1);
    }

    public function test_validation_and_expired_campaigns_are_closed(): void
    {
        Storage::fake('local');
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $this->actingAs($vendor)->post('/vendor/offers', array_merge($this->data(), ['price' => '1.234', 'target_quantity' => 0]))->assertSessionHasErrors(['price', 'target_quantity']);
        $this->post('/vendor/offers', array_merge($this->data(), ['closes_at' => now()->subDay()->setTimezone('Africa/Lagos')->format('Y-m-d\TH:i')]))->assertSessionHasErrors('closes_at');
        $offer = Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now()->subDays(2), 'closes_at' => now()->subDay()]);
        $this->get('/offers')->assertOk()->assertSee($offer->title)->assertSee('CLOSED');
        $this->get('/offers/'.$offer->slug)->assertOk()->assertSee('Closed')->assertDontSee('· Open');
        $draft = Offer::factory()->create(['vendor_id' => $vendor->id, 'closes_at' => now()->subMinute()]);
        $this->post('/vendor/offers/'.$draft->slug.'/publish')->assertSessionHasErrors('offer');
        $this->assertNull($draft->fresh()->published_at);
    }
}
