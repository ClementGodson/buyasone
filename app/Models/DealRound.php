<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DealRound extends Model
{
    use HasFactory;

    protected $fillable = ['offer_id', 'number', 'target_quantity', 'closes_at', 'next_target_quantity', 'next_duration_minutes'];

    protected function casts(): array
    {
        return ['closes_at' => 'immutable_datetime', 'target_quantity' => 'integer', 'number' => 'integer'];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeWithProgress(Builder $query): void
    {
        $query->withSum(['orders as funded_quantity' => fn (Builder $orders) => $orders->where('status', 'funded')], 'quantity')
            ->withSum(['orders as reserved_quantity' => fn (Builder $orders) => $orders->where('status', 'pending')->whereHas('paymentAttempt', fn (Builder $attempts) => $attempts->where('status', 'pending')->where('expires_at', '>', now()))], 'quantity');
    }

    public function fundedUnits(): int
    {
        if (array_key_exists('funded_quantity', $this->attributes)) {
            return (int) $this->attributes['funded_quantity'];
        }

        return (int) $this->orders()->where('status', 'funded')->sum('quantity');
    }

    public function reservedUnits(): int
    {
        if (array_key_exists('reserved_quantity', $this->attributes)) {
            return (int) $this->attributes['reserved_quantity'];
        }

        return (int) $this->orders()->where('status', 'pending')->whereHas('paymentAttempt', fn ($query) => $query->where('status', 'pending')->where('expires_at', '>', now()))->sum('quantity');
    }
}
