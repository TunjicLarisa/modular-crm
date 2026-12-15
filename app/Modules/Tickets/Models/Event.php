<?php

namespace App\Modules\Tickets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $table = 'ticketing_events';

    protected $fillable = [
        'name',
        'price_cents',
        'capacity',
        'available_tickets',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'capacity' => 'integer',
            'available_tickets' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
