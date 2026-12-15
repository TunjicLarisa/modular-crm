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
        // Keep the module schema manageable even when the module is disabled.
        $this->loadMigrationsFrom(
            __DIR__.'/../Database/Migrations'
        );

        if (! config('modules.tickets.enabled')) {
            return;
        }

        $registry->register(
            $this->app->make(TicketsProfileContributor::class)
        );

        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
    }
}
