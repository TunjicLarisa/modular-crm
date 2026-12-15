<?php

use App\Modules\Tickets\Controllers\TicketingController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/tickets')
    ->middleware(['api', 'auth:sanctum'])
    ->group(function () {

        Route::get('/events', [
            TicketingController::class, 'events',
        ]);

        Route::post('/events/{event}/purchase', [
            TicketingController::class, 'purchase',
        ]);

        Route::get('/orders/{order}', [
            TicketingController::class, 'showOrder',
        ]);
    });
