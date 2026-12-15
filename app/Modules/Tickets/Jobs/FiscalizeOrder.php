<?php

namespace App\Modules\Tickets\Jobs;

use App\Modules\Tickets\Enums\FiscalizationStatus;
use App\Modules\Tickets\Models\Order;
use App\Modules\Tickets\Services\Fiscalization\MockFiscalizationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class FiscalizeOrder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 15;

    public function __construct(
        public readonly int $orderId
    ) {}

    public function backoff(): array
    {
        return [5, 15];
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('fiscalization:'.$this->orderId))
                ->expireAfter(30)
                ->dontRelease(),
        ];
    }

    public function handle(MockFiscalizationService $service): void
    {
        $order = Order::findOrFail($this->orderId);

        // Skip orders that have already been successfully fiscalized.
        if ($order->fiscalization_status === FiscalizationStatus::Succeeded) {
            return;
        }

        $order->update([
            'fiscalization_status' => FiscalizationStatus::Processing,
        ]);

        try {
            // Reuse the same key across all attempts for this order.
            $receipt = $service->register(
                'ticketing-order-'.$order->id
            );

            $order->update([
                'fiscalization_status' => FiscalizationStatus::Succeeded,
                'fiscalization_receipt_number' => $receipt,
            ]);
        } catch (Throwable $exception) {
            $order->update([
                'fiscalization_status' => FiscalizationStatus::Pending,
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        Order::query()
            ->whereKey($this->orderId)
            ->where(
                'fiscalization_status',
                '!=',
                FiscalizationStatus::Succeeded->value
            )
            ->update([
                'fiscalization_status' => FiscalizationStatus::Failed->value,
            ]);
    }
}
