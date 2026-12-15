<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Tickets\Jobs\FiscalizeOrder;
use App\Modules\Tickets\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketPurchaseTest extends TestCase
{
    use RefreshDatabase;

    private function createEvent(int $availableTickets = 10): Event
    {
        return Event::create([
            'name' => 'Test Concert',
            'price_cents' => 2500,
            'capacity' => $availableTickets,
            'available_tickets' => $availableTickets,
        ]);
    }

    public function test_user_can_purchase_multiple_tickets(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $event = $this->createEvent();

        $this->postJson("/api/tickets/events/{$event->id}/purchase", [
            'quantity' => 2,
        ])->assertCreated();

        $this->assertDatabaseHas('ticketing_orders', [
            'user_id' => $user->id,
            'event_id' => $event->id,
            'quantity' => 2,
            'unit_price_cents' => 2500,
            'total_cents' => 5000,
            'fiscalization_status' => 'pending',
        ]);

        $this->assertDatabaseCount('ticketing_tickets', 2);

        $this->assertSame(
            8,
            $event->fresh()->available_tickets
        );

        Queue::assertPushed(FiscalizeOrder::class, 1);
    }

    public function test_user_cannot_purchase_more_tickets_than_available(): void
    {
        Queue::fake();

        Sanctum::actingAs(User::factory()->create());

        $event = $this->createEvent(1);

        $this->postJson("/api/tickets/events/{$event->id}/purchase", [
            'quantity' => 2,
        ])->assertConflict();

        $this->assertDatabaseCount('ticketing_orders', 0);
        $this->assertDatabaseCount('ticketing_tickets', 0);

        $this->assertSame(
            1,
            $event->fresh()->available_tickets
        );

        Queue::assertNothingPushed();
    }

    public function test_ticket_quantity_must_be_positive(): void
    {
        Queue::fake();

        Sanctum::actingAs(User::factory()->create());

        $event = $this->createEvent();

        $this->postJson("/api/tickets/events/{$event->id}/purchase", [
            'quantity' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('ticketing_orders', 0);

        Queue::assertNothingPushed();
    }

    public function test_unauthenticated_user_cannot_purchase_tickets(): void
    {
        $event = $this->createEvent();

        $this->postJson("/api/tickets/events/{$event->id}/purchase", [
            'quantity' => 1,
        ])->assertUnauthorized();

        $this->assertDatabaseCount('ticketing_orders', 0);
    }
}
