<?php

namespace App\Http\Controllers;

use App\Http\DealRoundManager;
use App\Models\GroupBuyRequest;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GroupBuyRequestController extends Controller
{
    public function start(Request $request, Offer $offer, DealRoundManager $manager): View|RedirectResponse
    {
        abort_unless($offer->published_at && ! $offer->unpublished_at, 404);
        if (! $request->user()) {
            $request->session()->put('join_offer_url', route('offers.show', $offer));

            return redirect()->route('login')->with('status', 'Sign in as a buyer to join this group buy.');
        }
        abort_unless($request->user()->account_type === 'buyer', 403);
        $round = DB::transaction(function () use ($offer, $manager) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            $manager->expireAttempts($locked);

            return $manager->latestRound($locked);
        });
        abort_if($round->closes_at->lessThanOrEqualTo(now()), 404);
        $groupRequest = GroupBuyRequest::where('buyer_id', $request->user()->id)->where('deal_round_id', $round->id)->whereDoesntHave('orders', fn ($query) => $query->whereIn('status', ['pending', 'funded', 'reconciliation']))->latest()->first();
        $fundedUnits = $round->fundedUnits();
        abort_if($fundedUnits >= $round->target_quantity, 404);
        $remaining = max(0, $round->target_quantity - $fundedUnits - $round->reservedUnits());

        return view('offers.join', compact('offer', 'round', 'groupRequest', 'remaining', 'fundedUnits'));
    }

    public function review(Request $request, Offer $offer, DealRoundManager $manager): View
    {
        abort_unless($request->user()->account_type === 'buyer', 403);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000000'], 'round_id' => ['required', 'integer']]);
        $round = $offer->currentRound;
        abort_unless($round && $offer->published_at && ! $offer->unpublished_at && $round->closes_at->isFuture() && $round->fundedUnits() < $round->target_quantity && $round->id === (int) $data['round_id'], 404);

        return view('offers.review', ['offer' => $offer, 'round' => $round, 'quantity' => (int) $data['quantity']]);
    }

    public function store(Request $request, Offer $offer, DealRoundManager $manager): RedirectResponse
    {
        abort_unless($request->user()->account_type === 'buyer', 403);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000000'], 'round_id' => ['required', 'integer']]);
        $created = DB::transaction(function () use ($request, $offer, $data, $manager) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            $manager->expireAttempts($locked);
            $round = $manager->latestRound($locked);
            abort_unless($locked->published_at && ! $locked->unpublished_at && $round->closes_at->isFuture() && $round->fundedUnits() < $round->target_quantity && $round->id === (int) $data['round_id'], 404);
            if (GroupBuyRequest::where('buyer_id', $request->user()->id)->where('deal_round_id', $round->id)->whereHas('orders', fn ($query) => $query->whereIn('status', ['pending', 'reconciliation']))->exists()) {
                throw ValidationException::withMessages(['quantity' => 'Resolve the current checkout before starting another request.']);
            }
            $groupRequest = GroupBuyRequest::where('buyer_id', $request->user()->id)->where('deal_round_id', $round->id)->whereDoesntHave('orders', fn ($query) => $query->whereIn('status', ['pending', 'funded', 'reconciliation']))->latest()->first();
            if (! $groupRequest) {
                $groupRequest = new GroupBuyRequest(['buyer_id' => $request->user()->id, 'offer_id' => $locked->id, 'deal_round_id' => $round->id]);
            }
            $groupRequest->fill(['quantity' => (int) $data['quantity'], 'unit_price_kobo' => $locked->price_kobo, 'total_kobo' => $locked->price_kobo * (int) $data['quantity']]);
            $created = ! $groupRequest->exists;
            $groupRequest->save();

            return $created;
        });

        return redirect()->to(route('buyer.dashboard').'#groups')->with('status', $created ? 'Request saved. Awaiting payment.' : 'Request updated. Awaiting payment.');
    }
}
