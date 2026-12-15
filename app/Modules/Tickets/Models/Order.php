<?php

namespace App\Modules\Tickets\Models;

use App\Models\User;
use App\Modules\Tickets\Enums\FiscalizationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'ticketing_orders';

    protected $fillable = [
        'user_id',
        'event_id',
        'quantity',
        'unit_price_cents',
        'total_cents',
        'paid_at',
        'fiscalization_status',
        'fiscalization_receipt_number',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
            'total_cents' => 'integer',
            'paid_at' => 'datetime',
            'fiscalization_status' => FiscalizationStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
