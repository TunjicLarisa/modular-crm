<?php

namespace Tests\Feature;

use App\Core\Users\Profile\ProfileContributorRegistry;
use App\Core\Users\Profile\UserProfileContributorInterface;
use App\Models\User;
use App\Modules\Tickets\Providers\TicketsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModularProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_registry_is_shared_as_singleton(): void
    {
        $first = app(ProfileContributorRegistry::class);
        $second = app(ProfileContributorRegistry::class);

        $this->assertSame($first, $second);
    }

    public function test_enabled_tickets_module_extends_user_profile(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.modules.tickets.orders', [])
            ->assertJsonPath('data.modules.tickets.purchased_tickets', []);
    }

    public function test_disabled_module_does_not_register_contributor(): void
    {
        config(['modules.tickets.enabled' => false]);

        $registry = new ProfileContributorRegistry;

        $provider = new TicketsServiceProvider($this->app);

        $provider->boot($registry);

        $this->assertArrayNotHasKey('tickets', $registry->all());
    }

    public function test_profile_accepts_new_module_without_core_changes(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        // Simulate a future module using only the public extension interface.
        $contributor = new class implements UserProfileContributorInterface
        {
            public function key(): string
            {
                return 'booking';
            }

            public function getData(User $user): array
            {
                return [
                    'bookings' => [
                        ['id' => 1],
                    ],
                ];
            }
        };

        app(ProfileContributorRegistry::class)
            ->register($contributor);

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.modules.booking.bookings.0.id', 1);
    }
}
