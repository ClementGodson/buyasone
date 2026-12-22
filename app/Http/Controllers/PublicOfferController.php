<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublicOfferController extends Controller
{
    public function home(): View
    {
        $offers = Offer::with(['vendor', 'currentRound' => fn ($query) => $query->withProgress()])->whereNotNull('published_at')->whereNull('unpublished_at')->latest('published_at')->get()->map->displayData()->all();

        return view('welcome', compact('offers'));
    }

    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $category = is_string($request->query('category')) ? $request->query('category') : 'All';
        $sort = is_string($request->query('sort')) ? $request->query('sort') : 'featured';
        $all = Offer::with(['vendor', 'currentRound' => fn ($query) => $query->withProgress()])->whereNotNull('published_at')->whereNull('unpublished_at')->latest('published_at')->get()->map->displayData();
        $offers = $all->filter(fn (array $offer) => ($category === 'All' || $offer['category'] === $category) && ($search === '' || str_contains(mb_strtolower($offer['name'].' '.$offer['vendor']), mb_strtolower($search))));
        $offers = match ($sort) {
            'price-low' => $offers->sortBy('price'), 'price-high' => $offers->sortByDesc('price'), default => $offers
        };

        return view('offers.index', ['offers' => $offers, 'categories' => $all->pluck('category')->unique()->sort()->values(), 'search' => $search, 'category' => $category, 'sort' => $sort]);
    }

    public function show(Offer $offer): View
    {
        abort_if($offer->published_at === null || $offer->unpublished_at !== null, 404);
        $offer->load(['vendor', 'currentRound' => fn ($query) => $query->withProgress()]);

        return view('offers.show', ['offer' => $offer->displayData()]);
    }

    public function image(Request $request, Offer $offer): Response
    {
        abort_unless(($offer->published_at !== null && $offer->unpublished_at === null) || ($request->user()?->account_type === 'vendor' && $request->user()->id === $offer->vendor_id), 404);
        abort_unless($offer->image_path && Storage::disk('local')->exists($offer->image_path), 404);

        return Storage::disk('local')->response($offer->image_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
