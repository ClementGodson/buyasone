<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = ['offer_id', 'deal_round_id', 'buyer_id', 'group_buy_request_id', 'checkout_key', 'quantity', 'unit_price_kobo', 'total_kobo', 'status'];

    public function paymentAttempt(): HasOne
    {
        return $this->hasOne(PaymentAttempt::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(DealRound::class, 'deal_round_id');
    }
}
