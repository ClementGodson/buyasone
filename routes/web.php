<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\GroupBuyRequestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicOfferController;
use App\Http\Controllers\SimulatedCheckoutController;
use App\Http\Controllers\VendorOfferController;
use App\Models\GroupBuyRequest;
use App\Models\Offer;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicOfferController::class, 'home'])->name('home');
Route::get('/offers', [PublicOfferController::class, 'index'])->name('offers.index');
Route::get('/offers/{offer}/image', [PublicOfferController::class, 'image'])->name('offers.image');
Route::get('/offers/{offer}', [PublicOfferController::class, 'show'])->name('offers.show');
Route::get('/offers/{offer}/join', [GroupBuyRequestController::class, 'start'])->name('offers.join');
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
    Route::get('/simulation/requests/{groupBuyRequest}', [SimulatedCheckoutController::class, 'create'])->name('simulated.checkout');
    Route::post('/simulation/requests/{groupBuyRequest}', [SimulatedCheckoutController::class, 'store'])->name('simulated.checkout.store');
    Route::get('/simulation/orders/{order}', [SimulatedCheckoutController::class, 'show'])->name('simulated.order');
    Route::post('/simulation/orders/{order}', [SimulatedCheckoutController::class, 'resolve'])->name('simulated.order.resolve');
    Route::get('/offers/{offer}/join/review', [GroupBuyRequestController::class, 'review'])->name('offers.join.review');
    Route::post('/offers/{offer}/join', [GroupBuyRequestController::class, 'store'])->name('offers.join.store');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/contact', [ProfileController::class, 'updateContact'])->name('profile.contact');
    Route::get('/auth/google/link', [GoogleAuthController::class, 'confirm'])->name('google.link.confirm');
    Route::post('/auth/google/link', [GoogleAuthController::class, 'link'])->name('google.link');
    Route::get('/buyer/dashboard', function () {
        abort_unless(auth()->user()->account_type === 'buyer', 403);

        return view('dashboard', ['role' => 'Buyer', 'groupBuyRequests' => GroupBuyRequest::with(['offer.currentRound', 'round', 'orders.paymentAttempt'])->where('buyer_id', auth()->id())->latest()->get()]);
    })->name('buyer.dashboard');
    Route::get('/vendor/dashboard', function () {
        abort_unless(auth()->user()->account_type === 'vendor', 403);

        return view('dashboard', ['role' => 'Vendor', 'listingCount' => Offer::where('vendor_id', auth()->id())->count()]);
    })->name('vendor.dashboard');
});

Route::middleware('auth')->prefix('vendor/offers')->name('vendor.offers.')->group(function () {
    Route::get('/', [VendorOfferController::class, 'index'])->name('index');
    Route::get('/create', [VendorOfferController::class, 'create'])->name('create');
    Route::post('/', [VendorOfferController::class, 'store'])->name('store');
    Route::get('/{offer}', [VendorOfferController::class, 'show'])->name('show');
    Route::get('/{offer}/edit', [VendorOfferController::class, 'edit'])->name('edit');
    Route::put('/{offer}', [VendorOfferController::class, 'update'])->name('update');
    Route::post('/{offer}/publish', [VendorOfferController::class, 'publish'])->name('publish');
    Route::post('/{offer}/stock', [VendorOfferController::class, 'confirmStock'])->name('stock');
    Route::post('/{offer}/rounds', [VendorOfferController::class, 'restartRound'])->name('rounds.start');
    Route::post('/{offer}/rounds/automatic', [VendorOfferController::class, 'scheduleRound'])->name('rounds.schedule');
    Route::post('/{offer}/unpublish', [VendorOfferController::class, 'unpublish'])->name('unpublish');
});
