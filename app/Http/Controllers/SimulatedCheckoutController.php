<?php

namespace App\Http\Controllers;

use App\Http\DealRoundManager;
use App\Models\GroupBuyRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SimulatedCheckoutController extends Controller
{
    public function create(Request $request, GroupBuyRequest $groupBuyRequest): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($request->user()->account_type === 'buyer' && $request->user()->id === $groupBuyRequest->buyer_id, 403);
        $groupBuyRequest->load(['offer', 'round']);

        return view('offers.simulated-checkout', ['groupBuyRequest' => $groupBuyRequest, 'checkoutKey' => (string) Str::uuid()]);
    }

    public function store(Request $request, GroupBuyRequest $groupBuyRequest, DealRoundManager $manager): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        $data = $request->validate(['checkout_key' => ['required', 'uuid']]);
        $order = $manager->checkout($groupBuyRequest, $request->user(), $data['checkout_key']);

        return redirect()->route('simulated.order', $order);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($request->user()->account_type === 'buyer' && $request->user()->id === $order->buyer_id, 403);
        $order->load(['offer', 'round', 'paymentAttempt']);

        return view('offers.simulated-order', compact('order'));
    }

    public function resolve(Request $request, Order $order, DealRoundManager $manager): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless($request->user()->account_type === 'buyer' && $request->user()->id === $order->buyer_id, 403);
        $data = $request->validate(['result' => ['required', 'in:funded,failed']]);
        $manager->resolve($order, $data['result'] === 'funded');

        return redirect()->route('simulated.order', $order);
    }
}
