<?php

namespace App\Providers;

use App\Core\Users\Profile\ProfileContributorRegistry;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Share a single registry instance across the core and its modules.
        $this->app->singleton(ProfileContributorRegistry::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-users', function (User $user) {
            return $user->is_admin;
        });

        Gate::define('view-user', function (User $user, User $target) {
            return $user->is_admin || $user->is($target);
        });
    }
}
