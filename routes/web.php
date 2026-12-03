<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', ['offers' => config('offers')]);
})->name('home');

Route::get('/offers', function (Request $request) {
    $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
    $category = is_string($request->query('category')) ? $request->query('category') : 'All';
    $sort = is_string($request->query('sort')) ? $request->query('sort') : 'featured';
    $offers = collect(config('offers'))->filter(fn (array $offer) => ($category === 'All' || $offer['category'] === $category)
        && ($search === '' || str_contains(mb_strtolower($offer['name'].' '.$offer['vendor']), mb_strtolower($search)))
    );
    $offers = match ($sort) {
        'price-low' => $offers->sortBy('price'),
        'price-high' => $offers->sortByDesc('price'),
        default => $offers,
    };

    return view('offers.index', [
        'offers' => $offers,
        'categories' => collect(config('offers'))->pluck('category')->unique()->sort()->values(),
        'search' => $search,
        'category' => $category,
        'sort' => $sort,
    ]);
})->name('offers.index');

Route::get('/offers/{slug}', function (string $slug) {
    $offer = collect(config('offers'))->firstWhere('slug', $slug);
    abort_if($offer === null, 404);

    return view('offers.show', ['offer' => $offer]);
})->name('offers.show');
