<?php

namespace App\Policies;

use App\Models\Offer;
use App\Models\User;

class OfferPolicy
{
    public function create(User $user): bool
    {
        return $user->account_type === 'vendor';
    }

    public function view(User $user, Offer $offer): bool
    {
        return $user->account_type === 'vendor' && $offer->vendor_id === $user->id;
    }

    public function update(User $user, Offer $offer): bool
    {
        return $this->view($user, $offer) && $offer->published_at === null;
    }

    public function unpublish(User $user, Offer $offer): bool
    {
        return $this->view($user, $offer) && $offer->published_at !== null && $offer->unpublished_at === null;
    }

    public function publish(User $user, Offer $offer): bool
    {
        return $this->update($user, $offer);
    }
}
