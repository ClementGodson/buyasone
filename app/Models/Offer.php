<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Offer extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'category', 'price_kobo', 'original_price_kobo', 'target_quantity', 'stock_quantity', 'closes_at', 'image_path'];

    protected function casts(): array
    {

        return ['vendor_id' => 'integer', 'target_quantity' => 'integer', 'stock_quantity' => 'integer', 'closes_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime', 'unpublished_at' => 'immutable_datetime', 'price_kobo' => 'integer', 'original_price_kobo' => 'integer'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function currentRound(): HasOne
    {
        return $this->hasOne(DealRound::class)->latestOfMany('number');
    }

    public function isExpired(): bool
    {
        return ($this->currentRound?->closes_at ?? $this->closes_at)->lessThanOrEqualTo(now());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function displayData(): array
    {
        $round = $this->currentRound;
        $target = $round?->target_quantity ?? $this->target_quantity;
        $funded = $round ? $round->fundedUnits() : 0;
        $reserved = $round ? $round->reservedUnits() : 0;

        return [
            'name' => $this->title, 'slug' => $this->slug,
            'vendor' => $this->vendor->name, 'contact_phone' => $this->vendor->hasValidContactPhone() && ($this->vendor->show_call || $this->vendor->show_whatsapp) ? $this->vendor->contact_phone : null, 'show_call' => (bool) $this->vendor->show_call, 'show_whatsapp' => (bool) $this->vendor->show_whatsapp, 'category' => $this->category,
            'description' => $this->description, 'image' => $this->demo_image_url ?: route('offers.image', $this),
            'price' => $this->price_kobo / 100, 'original' => $this->original_price_kobo ? $this->original_price_kobo / 100 : null,
            'discount' => $this->original_price_kobo ? (int) round((1 - $this->price_kobo / $this->original_price_kobo) * 100) : null,
            'minimum' => $target, 'funded_units' => $funded, 'sold_out' => $funded >= $target, 'reserved_out' => $funded < $target && $funded + $reserved >= $target, 'trending' => false,
            'expired' => $this->isExpired(), 'closes_at' => $round?->closes_at ?? $this->closes_at,
        ];
    }
}
