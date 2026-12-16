<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorOfferTest extends TestCase
{
    use RefreshDatabase;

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
