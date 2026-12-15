<?php

use App\Models\User;
use App\Modules\Tickets\Exceptions\InsufficientTicketsException;
use App\Modules\Tickets\Services\TicketPurchaseService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// Prevent accidental execution outside the testing environment.
if (! $app->environment('testing')) {
    exit(1);
}

$user = User::findOrFail((int) $argv[1]);
$eventId = (int) $argv[2];

echo "READY\n";
flush();

try {
    app(TicketPurchaseService::class)
        ->purchase($user, $eventId, 1);

    echo "RESULT: purchased\n";
} catch (InsufficientTicketsException) {
    echo "RESULT: sold_out\n";
}
