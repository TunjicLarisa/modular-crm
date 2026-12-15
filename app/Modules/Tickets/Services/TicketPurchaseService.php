<?php

namespace App\Modules\Tickets\Services;

use App\Models\User;
use App\Modules\Tickets\Enums\FiscalizationStatus;
use App\Modules\Tickets\Exceptions\InsufficientTicketsException;
use App\Modules\Tickets\Jobs\FiscalizeOrder;
use App\Modules\Tickets\Models\Event;
use App\Modules\Tickets\Models\Order;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TicketPurchaseService
{
    public function purchase(
        User $user,
        int $eventId,
        int $quantity
    ): Order {
        if ($quantity < 1 || $quantity > 100) {
            throw new InvalidArgumentException('Invalid ticket quantity.');
        }

        return DB::transaction(function () use ($user, $eventId, $quantity) {

            // Lock the event row to prevent concurrent purchases
            // from overselling the available ticket inventory.
            $event = Event::query()
                ->lockForUpdate()
                ->findOrFail($eventId);

            if ($event->available_tickets < $quantity) {
                throw new InsufficientTicketsException(
                    'Not enough tickets available.'
                );
            }

            // Preserve the ticket price at the time of purchase.
            $order = Order::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'quantity' => $quantity,
                'unit_price_cents' => $event->price_cents,
                'total_cents' => $event->price_cents * $quantity,
                'paid_at' => now(),
                'fiscalization_status' => FiscalizationStatus::Pending,
            ]);

            $order->tickets()->createMany(
                array_fill(0, $quantity, [])
            );

            $event->decrement('available_tickets', $quantity);

            // Store the fiscalization job atomically with the purchase.
            FiscalizeOrder::dispatch($order->id)
                ->onConnection('database')
                ->beforeCommit();

            return $order->load(['event', 'tickets']);

        }, 3);
    }
}
