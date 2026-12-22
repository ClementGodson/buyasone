<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupBuyRequest extends Model
{
    use HasFactory;

    protected $fillable = ['buyer_id', 'offer_id', 'deal_round_id', 'quantity', 'unit_price_kobo', 'total_kobo'];

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(DealRound::class, 'deal_round_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
}
