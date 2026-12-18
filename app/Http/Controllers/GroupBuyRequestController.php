<?php

namespace App\Http\Controllers;

use App\Models\GroupBuyRequest;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GroupBuyRequestController extends Controller
{
    public function start(Request $request, Offer $offer): View|RedirectResponse
    {
        abort_unless($offer->published_at && ! $offer->unpublished_at && ! $offer->isExpired(), 404);
        if (! $request->user()) {
            $request->session()->put('join_offer_url', route('offers.show', $offer));

            return redirect()->route('login')->with('status', 'Sign in as a buyer to join this group buy.');
        }
        abort_unless($request->user()->account_type === 'buyer', 403);

        if (GroupBuyRequest::where('buyer_id', $request->user()->id)->where('offer_id', $offer->id)->exists()) {
            return redirect()->to(route('buyer.dashboard').'#groups')->with('status', 'You already have a request for this offer; it has not changed.');
        }

        return view('offers.join', ['offer' => $offer]);
    }

    public function review(Request $request, Offer $offer): View
    {
        abort_unless($request->user()->account_type === 'buyer', 403);
        abort_unless($offer->published_at && ! $offer->unpublished_at && ! $offer->isExpired(), 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000000']]);

        return view('offers.review', ['offer' => $offer, 'quantity' => (int) $data['quantity']]);
    }

    public function store(Request $request, Offer $offer): RedirectResponse
    {
        abort_unless($request->user()->account_type === 'buyer', 403);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000000']]);
        $created = DB::transaction(function () use ($request, $offer, $data) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->published_at && ! $locked->unpublished_at && ! $locked->isExpired(), 404);
            $groupRequest = GroupBuyRequest::firstOrCreate(
                ['buyer_id' => $request->user()->id, 'offer_id' => $locked->id],
                ['quantity' => (int) $data['quantity'], 'unit_price_kobo' => $locked->price_kobo, 'total_kobo' => $locked->price_kobo * (int) $data['quantity']]
            );

            return $groupRequest->wasRecentlyCreated;
        });

        return redirect()->to(route('buyer.dashboard').'#groups')->with('status', $created ? 'Request saved. Awaiting payment.' : 'You already have a request for this offer; it has not changed.');
    }
}
