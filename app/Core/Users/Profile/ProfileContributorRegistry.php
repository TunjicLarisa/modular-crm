<?php

namespace App\Core\Users\Profile;

/**
 * Maintains a registry of active profile contributors,
 * allowing the CRM core to discover them without knowing
 * their concrete implementations.
 */
class ProfileContributorRegistry
{
    /**
     * @var array<string, UserProfileContributorInterface>
     */
    private array $contributors = [];

    public function register(
        UserProfileContributorInterface $contributor
    ): void {
        $this->contributors[$contributor->key()] = $contributor;
    }

    /**
     * @return array<string, UserProfileContributorInterface>
     */
    public function all(): array
    {
        return $this->contributors;
    }
}
