<?php

namespace App\Http\Controllers;

use App\Http\DealRoundManager;
use App\Models\DealRound;
use App\Models\Offer;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VendorOfferController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('create', Offer::class);

        return view('vendor.offers.index', ['offers' => Offer::where('vendor_id', $request->user()->id)->latest()->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Offer::class);

        return view('vendor.offers.form', ['offer' => new Offer]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Offer::class);
        $data = $this->validatedOffer($request, true);
        $path = $request->file('image')->store('offers', 'local');
        if (! $path) {
            throw ValidationException::withMessages(['image' => 'Could not store the image.']);
        }
        $offer = new Offer($data);
        $offer->stock_quantity ??= $offer->target_quantity;
        $offer->vendor_id = $request->user()->id;
        $offer->slug = Str::slug($offer->title).'-'.Str::lower(Str::random(12));
        $offer->image_path = $path;
        DB::transaction(function () use ($offer, $request): void {
            $this->saveEnquiryPreferences($request);
            $offer->save();
        });

        return redirect()->route('vendor.offers.show', $offer)->with('status', 'Draft saved.');
    }

    public function show(Offer $offer): View
    {
        Gate::authorize('view', $offer);
        $offer->load('vendor');

        $round = DB::transaction(function () use ($offer) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();

            return app(DealRoundManager::class)->latestRound($locked);
        });

        $fundedUnits = $round->fundedUnits();

        return view('vendor.offers.show', compact('offer', 'round', 'fundedUnits'));
    }

    public function edit(Offer $offer): View
    {
        Gate::authorize('update', $offer);

        return view('vendor.offers.form', compact('offer'));
    }

    public function update(Request $request, Offer $offer): RedirectResponse
    {
        Gate::authorize('update', $offer);
        $data = $this->validatedOffer($request, false);
        $old = null;
        DB::transaction(function () use ($request, $offer, $data, &$old) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $locked);
            $originalKobo = array_key_exists('original_price_kobo', $data) ? $data['original_price_kobo'] : $locked->original_price_kobo;
            if ($originalKobo !== null && $originalKobo <= $data['price_kobo']) {
                throw ValidationException::withMessages(['original_price' => 'The original price must be greater than the group price.']);
            }
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('offers', 'local');
                if (! $path) {
                    throw ValidationException::withMessages(['image' => 'Could not store the image.']);
                }
                $old = $locked->image_path;
                $locked->image_path = $path;
            }
            $this->saveEnquiryPreferences($request);
            $locked->fill($data)->save();
            DealRound::where('offer_id', $locked->id)->where('number', 1)->update(['target_quantity' => $locked->target_quantity, 'closes_at' => $locked->closes_at]);
        });
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return redirect()->route('vendor.offers.show', $offer)->with('status', 'Draft updated.');
    }

    public function publish(Offer $offer, DealRoundManager $manager): RedirectResponse
    {
        DB::transaction(function () use ($offer, $manager) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('publish', $locked);
            if ($locked->isExpired() || ! $locked->image_path || ! Storage::disk('local')->exists($locked->image_path) || blank($locked->title) || blank($locked->description) || blank($locked->category) || $locked->price_kobo < 1 || $locked->target_quantity < 1) {
                throw ValidationException::withMessages(['offer' => 'Complete the offer, provide an image and choose a future closing time before publishing.']);
            }
            $locked->published_at = now();
            $locked->save();
            $manager->latestRound($locked);
        });

        return redirect()->route('vendor.offers.show', $offer)->with('status', 'Offer published.');
    }

    public function unpublish(Request $request, Offer $offer, DealRoundManager $manager): RedirectResponse
    {
        Gate::authorize('unpublish', $offer);
        $request->validate(['confirm' => ['accepted']]);

        DB::transaction(function () use ($offer, $manager) {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('unpublish', $locked);
            $manager->expireAttempts($locked);
            if (Order::where('offer_id', $locked->id)->whereIn('status', ['pending', 'funded', 'reconciliation'])->exists()) {
                throw ValidationException::withMessages(['offer' => 'Resolve pending payments and funded orders before unpublishing.']);
            }
            $locked->unpublished_at = now();
            $locked->save();
        });

        return redirect()->route('vendor.offers.show', $offer)->with('status', 'Offer unpublished.');
    }

    public function confirmStock(Request $request, Offer $offer, DealRoundManager $manager): RedirectResponse
    {
        Gate::authorize('view', $offer);
        $data = $request->validate(['stock_quantity' => ['required', 'integer', 'min:1', 'max:1000000']]);

        DB::transaction(function () use ($offer, $data, $manager): void {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('view', $locked);
            $round = $manager->latestRound($locked);
            if (($locked->stock_quantity !== null && $locked->stock_quantity >= $round->target_quantity) || $locked->unpublished_at !== null) {
                throw ValidationException::withMessages(['stock_quantity' => 'Stock is already confirmed or this listing is unpublished.']);
            }
            if ((int) $data['stock_quantity'] < $round->target_quantity) {
                throw ValidationException::withMessages(['stock_quantity' => 'Confirm at least the published target quantity.']);
            }
            $locked->stock_quantity = (int) $data['stock_quantity'];
            $locked->save();
        });

        return redirect()->route('vendor.offers.show', $offer)->with('status', 'Stock confirmed.');
    }

    public function restartRound(Request $request, Offer $offer, DealRoundManager $manager): RedirectResponse
    {
        Gate::authorize('view', $offer);
        $data = $request->validate(['round_id' => ['required', 'integer'], 'target_quantity' => ['required', 'integer', 'min:1', 'max:1000000'], 'closes_at' => ['required', 'date_format:Y-m-d\TH:i'], 'confirm' => ['accepted']]);
        DB::transaction(function () use ($offer, $data, $manager): void {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('view', $locked);
            $round = DealRound::where('offer_id', $locked->id)->findOrFail($data['round_id']);
            $deadline = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['closes_at'], 'Africa/Lagos')->utc();
            $manager->startNextRound($locked, $round, (int) $data['target_quantity'], $deadline);
        }, 3);

        return redirect()->route('vendor.offers.show', $offer)->with('status', 'New round started.');
    }

    public function scheduleRound(Request $request, Offer $offer, DealRoundManager $manager): RedirectResponse
    {
        Gate::authorize('view', $offer);
        $data = $request->validate(['round_id' => ['required', 'integer'], 'target_quantity' => ['required', 'integer', 'min:1', 'max:1000000'], 'duration_minutes' => ['required', 'integer', 'min:1', 'max:525600'], 'confirm' => ['accepted']]);
        DB::transaction(function () use ($offer, $data, $manager): void {
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('view', $locked);
            $round = $manager->latestRound($locked);
            if ($round->id !== (int) $data['round_id'] || $round->fundedUnits() >= $round->target_quantity || $round->closes_at->lessThanOrEqualTo(now()) || ! $locked->published_at || $locked->unpublished_at) {
                throw ValidationException::withMessages(['round' => 'This round is no longer open.']);
            }
            $round->update(['next_target_quantity' => (int) $data['target_quantity'], 'next_duration_minutes' => (int) $data['duration_minutes']]);
        }, 3);

        return redirect()->route('vendor.offers.show', $offer)->with('status', 'One automatic next round scheduled.');
    }

    private function saveEnquiryPreferences(Request $request): void
    {
        if (! $request->boolean('update_enquiry_preferences')) {
            return;
        }

        $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        if (($request->boolean('show_call') || $request->boolean('show_whatsapp')) && ! $user->hasValidContactPhone()) {
            throw ValidationException::withMessages(['contact_phone' => 'Add a valid international phone number in Profile before enabling buyer enquiries.']);
        }
        $user->show_call = $request->boolean('show_call');
        $user->show_whatsapp = $request->boolean('show_whatsapp');
        $user->save();
    }

    private function validatedOffer(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:80'],
            'price' => ['required', 'string', 'regex:/\A[0-9]{1,9}(?:\.[0-9]{1,2})?\z/'],
            'original_price' => ['nullable', 'string', 'regex:/\A[0-9]{1,9}(?:\.[0-9]{1,2})?\z/'],
            'target_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'stock_quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'closes_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        if ($request->boolean('update_enquiry_preferences')) {
            $request->validate(['show_call' => ['sometimes', 'boolean'], 'show_whatsapp' => ['sometimes', 'boolean']]);
            if (($request->boolean('show_call') || $request->boolean('show_whatsapp')) && ! $request->user()->hasValidContactPhone()) {
                throw ValidationException::withMessages(['contact_phone' => 'Add a valid international phone number in Profile before enabling buyer enquiries.']);
            }
        }

        $closing = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['closes_at'], 'Africa/Lagos')->utc();
        if (! $closing->isFuture()) {
            throw ValidationException::withMessages(['closes_at' => 'The closing date and time must be in the future (Lagos time).']);
        }
        [$whole, $fraction] = array_pad(explode('.', $data['price'], 2), 2, '');
        $kobo = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        if ($kobo < 1) {
            throw ValidationException::withMessages(['price' => 'The group price must be greater than zero.']);
        }

        $result = ['title' => $data['title'], 'description' => $data['description'], 'category' => $data['category'], 'price_kobo' => $kobo, 'target_quantity' => (int) $data['target_quantity'], 'closes_at' => $closing];
        if ($request->exists('stock_quantity')) {
            $result['stock_quantity'] = isset($data['stock_quantity']) ? (int) $data['stock_quantity'] : null;
        }
        if ($request->exists('original_price')) {
            $original = $data['original_price'] ?? null;
            $originalKobo = null;
            if ($original !== null) {
                [$originalWhole, $originalFraction] = array_pad(explode('.', $original, 2), 2, '');
                $originalKobo = ((int) $originalWhole * 100) + (int) str_pad($originalFraction, 2, '0');
                if ($originalKobo <= $kobo) {
                    throw ValidationException::withMessages(['original_price' => 'The original price must be greater than the group price.']);
                }
            }
            $result['original_price_kobo'] = $originalKobo;
        }

        return $result;
    }
}
