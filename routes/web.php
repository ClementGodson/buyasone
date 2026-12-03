<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\GoogleAuthController;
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

Route::middleware('guest')->group(function () {
    Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
    Route::post('/login', [AccountController::class, 'login']);
    Route::post('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect')->middleware('throttle:10,1');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::get('/auth/google/link', [GoogleAuthController::class, 'confirm'])->name('google.link.confirm');
    Route::post('/auth/google/link', [GoogleAuthController::class, 'link'])->name('google.link');
    Route::get('/buyer/dashboard', function () {
        abort_unless(auth()->user()->account_type === 'buyer', 403);

        return view('dashboard', ['role' => 'Buyer']);
    })->name('buyer.dashboard');
    Route::get('/vendor/dashboard', function () {
        abort_unless(auth()->user()->account_type === 'vendor', 403);

        return view('dashboard', ['role' => 'Vendor']);
    })->name('vendor.dashboard');
});
