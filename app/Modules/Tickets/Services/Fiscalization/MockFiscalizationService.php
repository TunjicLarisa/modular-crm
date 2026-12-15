<?php

namespace App\Modules\Tickets\Services\Fiscalization;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Simulates an unreliable external fiscalization service
 * with persistent idempotency support.
 */
class MockFiscalizationService
{
    public function register(string $idempotencyKey): string
    {
        $existingReceipt = $this->findReceipt($idempotencyKey);

        if ($existingReceipt !== null) {
            return $existingReceipt;
        }

        $outcome = $this->outcome();

        if ($outcome === 2) {
            throw new RuntimeException('Fiscalization service unavailable.');
        }

        // Persist the receipt only once, even during concurrent requests.
        DB::table('mock_fiscalization_receipts')->upsert(
            [
                [
                    'idempotency_key' => $idempotencyKey,
                    'receipt_number' => (string) Str::uuid(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ],
            ['idempotency_key'],
            ['idempotency_key']
        );

        if ($outcome === 3) {
            // Simulate a timeout after the external service accepted the request.
            sleep(2);

            throw new RuntimeException('Fiscalization response timed out.');
        }

        return $this->findReceipt($idempotencyKey)
            ?? throw new RuntimeException('Receipt not found.');
    }

    private function findReceipt(string $idempotencyKey): ?string
    {
        return DB::table('mock_fiscalization_receipts')
            ->where('idempotency_key', $idempotencyKey)
            ->value('receipt_number');
    }

    protected function outcome(): int
    {
        return random_int(1, 3);
    }
}
