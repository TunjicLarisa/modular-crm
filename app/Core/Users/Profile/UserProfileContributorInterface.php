<?php

namespace App\Core\Users\Profile;

use App\Models\User;

/**
 * Defines how modules contribute additional data to a user profile
 * without introducing module-specific dependencies into the CRM core.
 */
interface UserProfileContributorInterface
{
    /**
     * Unique key used to identify the contributor in the profile response.
     */
    public function key(): string;

    /**
     * Returns module-specific profile data for the given user.
     */
    public function getData(User $user): array;
}
