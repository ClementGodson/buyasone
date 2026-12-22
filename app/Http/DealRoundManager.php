<?php

namespace App\Http;

use App\Models\DealRound;
use App\Models\GroupBuyRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DealRoundManager
{
    public function currentRound(Offer $offer): DealRound
    {
        return DealRound::firstOrCreate(['offer_id' => $offer->id, 'number' => 1], ['target_quantity' => $offer->target_quantity, 'closes_at' => $offer->closes_at]);
    }

    public function latestRound(Offer $offer): DealRound
    {
        return DealRound::where('offer_id', $offer->id)->orderByDesc('number')->first() ?? $this->currentRound($offer);
    }

    public function checkout(GroupBuyRequest $groupRequest, User $buyer, string $key): Order
    {
        return DB::transaction(function () use ($groupRequest, $buyer, $key): Order {
            $offer = Offer::whereKey($groupRequest->offer_id)->lockForUpdate()->firstOrFail();
            $groupRequest = GroupBuyRequest::findOrFail($groupRequest->id);
            abort_unless($buyer->account_type === 'buyer' && $groupRequest->buyer_id === $buyer->id, 403);
            $this->expireAttempts($offer);
            $existing = Order::where('checkout_key', $key)->first();
            if ($existing) {
                abort_unless($existing->buyer_id === $buyer->id && $existing->group_buy_request_id === $groupRequest->id, 403);

                return $existing;
            }
            $round = $this->latestRound($offer);
            if (! $offer->published_at || $offer->unpublished_at || $round->closes_at->lessThanOrEqualTo(now()) || (int) $groupRequest->deal_round_id !== $round->id) {
                throw ValidationException::withMessages(['checkout' => 'This round is no longer open.']);
            }
            if ($offer->stock_quantity === null || $offer->stock_quantity < $round->target_quantity) {
                throw ValidationException::withMessages(['checkout' => 'The vendor must confirm stock for this round.']);
            }
            if (Order::where('group_buy_request_id', $groupRequest->id)->whereIn('status', ['pending', 'funded', 'reconciliation'])->exists()) {
                throw ValidationException::withMessages(['checkout' => 'This request has already entered checkout.']);
            }
            $remaining = $round->target_quantity - $round->fundedUnits() - $round->reservedUnits();
            if ($groupRequest->quantity > $remaining) {
                throw ValidationException::withMessages(['checkout' => 'Not enough units are currently available.']);
            }
            $order = Order::create(['offer_id' => $offer->id, 'deal_round_id' => $round->id, 'buyer_id' => $buyer->id, 'group_buy_request_id' => $groupRequest->id, 'checkout_key' => $key, 'quantity' => $groupRequest->quantity, 'unit_price_kobo' => $groupRequest->unit_price_kobo, 'total_kobo' => $groupRequest->total_kobo, 'status' => 'pending']);
            PaymentAttempt::create(['order_id' => $order->id, 'status' => 'pending', 'expires_at' => now()->addMinutes(15)]);

            return $order;
        }, 3);
    }

    public function expireAttempts(Offer $offer): void
    {
        $orders = Order::where('offer_id', $offer->id)->where('status', 'pending')->whereHas('paymentAttempt', fn ($query) => $query->where('status', 'pending')->where('expires_at', '<=', now()))->get();
        foreach ($orders as $order) {
            $order->paymentAttempt()->update(['status' => 'expired']);
            $order->update(['status' => 'expired']);
        }
    }

    public function resolve(Order $order, bool $funded): Order
    {
        return DB::transaction(function () use ($order, $funded): Order {
            $offer = Offer::whereKey($order->offer_id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($order->id)->firstOrFail();
            $attempt = $order->paymentAttempt()->firstOrFail();
            if ($order->status === 'funded' || $order->status === 'reconciliation') {
                return $order;
            }
            if (! $funded) {
                if ($attempt->status === 'pending') {
                    $attempt->update(['status' => 'failed']);
                    $order->update(['status' => 'failed']);
                }

                return $order;
            }
            if ($attempt->status !== 'pending' || $attempt->expires_at->lessThanOrEqualTo(now())) {
                $attempt->update(['status' => 'reconciliation']);
                $order->update(['status' => 'reconciliation']);

                return $order;
            }
            $round = DealRound::findOrFail($order->deal_round_id);
            if ($round->fundedUnits() + $order->quantity > $round->target_quantity) {
                $attempt->update(['status' => 'reconciliation']);
                $order->update(['status' => 'reconciliation']);

                return $order;
            }
            $attempt->update(['status' => 'funded']);
            $order->update(['status' => 'funded']);
            if ($round->fundedUnits() === $round->target_quantity && $round->next_target_quantity !== null && $round->next_duration_minutes !== null) {
                $this->startNextRound($offer, $round, $round->next_target_quantity, now()->addMinutes($round->next_duration_minutes));
            }

            return $order;
        }, 3);
    }

    public function startNextRound(Offer $offer, DealRound $round, int $target, CarbonInterface $deadline): DealRound
    {
        $existing = DealRound::where('offer_id', $offer->id)->where('number', $round->number + 1)->first();
        if ($existing) {
            return $existing;
        }
        if ($round->fundedUnits() !== $round->target_quantity || $deadline->lessThanOrEqualTo(now()) || ! $offer->published_at || $offer->unpublished_at) {
            throw ValidationException::withMessages(['round' => 'Only a sold-out published round can be reopened.']);
        }
        $next = DealRound::create(['offer_id' => $offer->id, 'number' => $round->number + 1, 'target_quantity' => $target, 'closes_at' => $deadline]);
        $round->update(['next_target_quantity' => null, 'next_duration_minutes' => null]);
        $offer->update(['stock_quantity' => $target]);

        return $next;
    }
}
