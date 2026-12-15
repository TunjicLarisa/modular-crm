<?php

namespace App\Modules\Tickets\Database\Seeders;

use App\Modules\Tickets\Models\Event;
use Illuminate\Database\Seeder;

class TicketingSeeder extends Seeder
{
    public function run(): void
    {
        Event::firstOrCreate(
            ['name' => 'Summer Music Festival'],
            [
                'price_cents' => 2500,
                'capacity' => 100,
                'available_tickets' => 100,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Exclusive Concert'],
            [
                'price_cents' => 5000,
                'capacity' => 1,
                'available_tickets' => 1,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Sold Out Concert'],
            [
                'price_cents' => 3500,
                'capacity' => 50,
                'available_tickets' => 0,
            ]
        );
    }
}
