<?php

namespace App\Modules\Tickets\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tickets\Exceptions\InsufficientTicketsException;
use App\Modules\Tickets\Models\Event;
use App\Modules\Tickets\Models\Order;
use App\Modules\Tickets\Requests\PurchaseTicketsRequest;
use App\Modules\Tickets\Services\TicketPurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketingController extends Controller
{
    public function events(): JsonResponse
    {
        return response()->json(
            Event::query()->orderBy('id')->paginate(15)
        );
    }

    public function purchase(
        PurchaseTicketsRequest $request,
        Event $event,
        TicketPurchaseService $purchaseService
    ): JsonResponse {
        try {
            $order = $purchaseService->purchase(
                $request->user(),
                $event->id,
                (int) $request->validated('quantity')
            );

            return response()->json([
                'data' => $order,
            ], 201);

        } catch (InsufficientTicketsException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }

    public function showOrder(
        Request $request,
        Order $order
    ): JsonResponse {
        abort_unless(
            $request->user()->is_admin ||
            (int) $order->user_id === (int) $request->user()->id,
            403
        );

        return response()->json([
            'data' => $order->load(['event', 'tickets']),
        ]);
    }
}
