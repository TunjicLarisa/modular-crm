<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Tickets\Models\Event;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class TicketConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_two_buyers_cannot_purchase_the_last_ticket(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $event = Event::create([
            'name' => 'Exclusive Concert',
            'price_cents' => 5000,
            'capacity' => 1,
            'available_tickets' => 1,
        ]);

        $firstProcess = $this->purchaseProcess(
            $firstUser->id,
            $event->id
        );

        $secondProcess = $this->purchaseProcess(
            $secondUser->id,
            $event->id
        );

        // Hold the event lock until both buyers are ready.
        DB::beginTransaction();

        try {
            Event::query()->lockForUpdate()->findOrFail($event->id);

            $firstProcess->start();
            $secondProcess->start();

            foreach ([$firstProcess, $secondProcess] as $process) {
                $ready = $process->waitUntil(
                    fn ($type, $output) => str_contains($output, 'READY')
                );

                $this->assertTrue($ready);
                $this->assertTrue($process->isRunning());
            }

            // Release the lock so both purchases can compete.
            DB::commit();

            foreach ([$firstProcess, $secondProcess] as $process) {
                $this->assertSame(
                    0,
                    $process->wait(),
                    $process->getErrorOutput()
                );
            }

            $output = $firstProcess->getOutput()
                .$secondProcess->getOutput();

            $this->assertSame(1, substr_count($output, 'RESULT: purchased'));
            $this->assertSame(1, substr_count($output, 'RESULT: sold_out'));

            $this->assertSame(
                0,
                $event->fresh()->available_tickets
            );

            $this->assertDatabaseCount('ticketing_orders', 1);
            $this->assertDatabaseCount('ticketing_tickets', 1);
            $this->assertDatabaseCount('jobs', 1);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            $firstProcess->stop();
            $secondProcess->stop();
        }
    }

    private function purchaseProcess(int $userId, int $eventId): Process
    {
        return new Process(
            [
                PHP_BINARY,
                base_path('tests/Support/purchase-ticket.php'),
                (string) $userId,
                (string) $eventId,
            ],
            base_path(),
            [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'mysql',
                'DB_DATABASE' => DB::connection()->getDatabaseName(),
                'DB_QUEUE_CONNECTION' => 'mysql',
                'QUEUE_CONNECTION' => 'database',
                'MODULE_TICKETS_ENABLED' => 'true',
            ],
            timeout: 30
        );
    }
}
