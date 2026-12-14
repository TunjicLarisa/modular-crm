<?php

namespace App\Modules\Tickets\Providers;

use App\Core\Users\Profile\ProfileContributorRegistry;
use App\Modules\Tickets\Profile\TicketsProfileContributor;
use Illuminate\Support\ServiceProvider;

/**
 * Registers module-specific functionality when the module is enabled.
 */
class TicketsServiceProvider extends ServiceProvider
{
    public function boot(ProfileContributorRegistry $registry): void
    {
        if (! config('modules.tickets.enabled')) {
            return;
        }

        $registry->register(
            $this->app->make(TicketsProfileContributor::class)
        );
    }
}
