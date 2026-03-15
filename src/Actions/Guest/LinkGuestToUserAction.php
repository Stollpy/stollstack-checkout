<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Guest;

use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Events\GuestConvertedToUser;
use StollStack\Feature\Checkout\Models\GuestCustomer;

class LinkGuestToUserAction
{
    public function execute(GuestCustomer $guest, HasBilling $user): void
    {
        $guest->orders()->update([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => $user->getKey(),
        ]);

        $guest->update([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->getKey(),
            'converted_at' => now(),
        ]);

        GuestConvertedToUser::dispatch($guest, $user);
    }
}
