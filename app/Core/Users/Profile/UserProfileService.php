<?php

namespace App\Core\Users\Profile;

use App\Models\User;

/**
 * Aggregates profile data from registered contributors
 * without depending on individual modules.
 */
class UserProfileService
{
    public function __construct(
        private readonly ProfileContributorRegistry $registry
    ) {}

    public function getModuleData(User $user): array
    {
        $modules = [];

        foreach ($this->registry->all() as $key => $contributor) {
            $modules[$key] = $contributor->getData($user);
        }

        return $modules;
    }
}
