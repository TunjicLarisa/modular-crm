<?php

namespace App\Modules\Tickets\Profile;

use App\Core\Users\Profile\UserProfileContributorInterface;
use App\Models\User;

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
        return [
            'orders' => [],
            'purchased_tickets' => [],
        ];
    }
}
