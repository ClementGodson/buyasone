<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'category', 'price_kobo', 'original_price_kobo', 'target_quantity', 'closes_at', 'image_path'];

    protected function casts(): array
    {
        return ['vendor_id' => 'integer', 'target_quantity' => 'integer', 'closes_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime', 'unpublished_at' => 'immutable_datetime', 'price_kobo' => 'integer', 'original_price_kobo' => 'integer'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function isExpired(): bool
    {
        return $this->closes_at->lessThanOrEqualTo(now());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function displayData(): array
    {
        return [
            'name' => $this->title, 'slug' => $this->slug,
            'vendor' => $this->vendor->name, 'category' => $this->category,
            'description' => $this->description, 'image' => $this->demo_image_url ?: route('offers.image', $this),
            'price' => $this->price_kobo / 100, 'original' => $this->original_price_kobo ? $this->original_price_kobo / 100 : null,
            'discount' => $this->original_price_kobo ? (int) round((1 - $this->price_kobo / $this->original_price_kobo) * 100) : null,
            'minimum' => $this->target_quantity, 'funded_units' => 0, 'trending' => false,
            'expired' => $this->isExpired(), 'closes_at' => $this->closes_at,
        ];
    }
}
