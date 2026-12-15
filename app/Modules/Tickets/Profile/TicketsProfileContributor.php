<?php

namespace App\Modules\Tickets\Profile;

use App\Core\Users\Profile\UserProfileContributorInterface;
use App\Models\User;
use App\Modules\Tickets\Models\Order;

/**
 * Exposes ticket-related data through the CRM profile
 * extension mechanism.
 */
class TicketsProfileContributor implements UserProfileContributorInterface
{
    public function key(): string
    {
        return 'tickets';
    }

    public function getData(User $user): array
    {
        $orders = Order::query()
            ->where('user_id', $user->id)
            ->with(['event', 'tickets'])
            ->latest('id')
            ->get();

        return [
            'orders' => $orders->toArray(),
            'purchased_tickets' => $orders
                ->pluck('tickets')
                ->collapse()
                ->values()
                ->toArray(),
        ];
    }
}
