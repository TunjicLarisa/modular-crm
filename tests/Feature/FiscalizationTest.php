<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Tickets\Enums\FiscalizationStatus;
use App\Modules\Tickets\Jobs\FiscalizeOrder;
use App\Modules\Tickets\Models\Event;
use App\Modules\Tickets\Models\Order;
use App\Modules\Tickets\Services\Fiscalization\MockFiscalizationService;
use App\Modules\Tickets\Services\TicketPurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class FiscalizationTest extends TestCase
{
    use RefreshDatabase;

    private function createPaidOrder(bool $fakeQueue = true): Order
    {
        if ($fakeQueue) {
            Queue::fake();
        }

        $user = User::factory()->create();

        $event = Event::create([
            'name' => 'Test Concert',
            'price_cents' => 2500,
            'capacity' => 10,
            'available_tickets' => 10,
        ]);

        return app(TicketPurchaseService::class)
            ->purchase($user, $event->id, 1);
    }

    private function successfulService(): MockFiscalizationService
    {
        return new class extends MockFiscalizationService
        {
            protected function outcome(): int
            {
                return 1;
            }
        };
    }

    public function test_purchase_dispatches_fiscalization_job(): void
    {
        $order = $this->createPaidOrder();

        Queue::assertPushed(
            FiscalizeOrder::class,
            fn (FiscalizeOrder $job) => $job->orderId === $order->id
        );

        $this->assertSame(
            FiscalizationStatus::Pending,
            $order->fiscalization_status
        );

        $this->assertDatabaseCount('mock_fiscalization_receipts', 0);
    }

    public function test_order_is_successfully_fiscalized(): void
    {
        $order = $this->createPaidOrder();

        $job = new FiscalizeOrder($order->id);

        $job->handle($this->successfulService());

        $order->refresh();

        $this->assertSame(
            FiscalizationStatus::Succeeded,
            $order->fiscalization_status
        );

        $this->assertNotEmpty(
            $order->fiscalization_receipt_number
        );

        $this->assertDatabaseCount('mock_fiscalization_receipts', 1);
    }

    public function test_order_cannot_be_fiscalized_twice(): void
    {
        $order = $this->createPaidOrder();

        $service = $this->successfulService();

        (new FiscalizeOrder($order->id))->handle($service);

        $order->refresh();

        $receipt = $order->fiscalization_receipt_number;

        // A duplicate job must not call the external service again.
        $mock = $this->mock(MockFiscalizationService::class);
        $mock->shouldNotReceive('register');

        (new FiscalizeOrder($order->id))->handle($mock);

        $this->assertDatabaseCount('mock_fiscalization_receipts', 1);

        $this->assertSame(
            $receipt,
            $order->fresh()->fiscalization_receipt_number
        );
    }

    public function test_retry_after_timeout_reuses_existing_receipt(): void
    {
        $order = $this->createPaidOrder();

        $service = new class extends MockFiscalizationService
        {
            protected function outcome(): int
            {
                return 3;
            }
        };

        // The external service accepts the request,
        // but the response is lost.
        $exception = null;

        try {
            (new FiscalizeOrder($order->id))->handle($service);
        } catch (RuntimeException $exception) {
            // Simulate the worker catching a failed attempt.
        }

        $this->assertSame(
            'Fiscalization response timed out.',
            $exception?->getMessage()
        );

        $this->assertSame(
            FiscalizationStatus::Pending,
            $order->fresh()->fiscalization_status
        );

        $this->assertDatabaseCount('mock_fiscalization_receipts', 1);

        // A retry must reuse the existing external receipt.
        (new FiscalizeOrder($order->id))->handle($service);

        $order->refresh();

        $this->assertSame(
            FiscalizationStatus::Succeeded,
            $order->fiscalization_status
        );

        $this->assertNotEmpty(
            $order->fiscalization_receipt_number
        );

        $this->assertDatabaseCount('mock_fiscalization_receipts', 1);

        $this->assertDatabaseHas('mock_fiscalization_receipts', [
            'idempotency_key' => 'ticketing-order-'.$order->id,
            'receipt_number' => $order->fiscalization_receipt_number,
        ]);
    }

    public function test_fiscalization_fails_after_maximum_attempts(): void
    {
        config(['queue.default' => 'database']);
        $order = $this->createPaidOrder(false);

        $service = new class extends MockFiscalizationService
        {
            protected function outcome(): int
            {
                return 2;
            }
        };

        $this->app->instance(
            MockFiscalizationService::class,
            $service
        );

        $worker = app('queue.worker');
        $options = new WorkerOptions;

        try {
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                $job = Queue::connection('database')->pop();

                $this->assertNotNull($job);
                $this->assertSame($attempt, $job->attempts());

                // The external service is expected to fail on every attempt.
                $this->assertThrows(
                    fn () => $worker->process('database', $job, $options),
                    RuntimeException::class,
                    'Fiscalization service unavailable.'
                );

                if ($attempt < 3) {
                    $this->assertSame(
                        FiscalizationStatus::Pending,
                        $order->fresh()->fiscalization_status
                    );

                    $this->assertDatabaseHas('jobs', [
                        'attempts' => $attempt,
                    ]);

                    $this->travel($attempt === 1 ? 6 : 16)->seconds();
                }
            }

            $this->assertSame(
                FiscalizationStatus::Failed,
                $order->fresh()->fiscalization_status
            );

            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('mock_fiscalization_receipts', 0);
        } finally {
            $this->travelBack();
        }
    }
}
