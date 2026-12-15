<?php

namespace Database\Seeders;

use App\Modules\Tickets\Database\Seeders\TicketingSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(UserSeeder::class);

        if (config('modules.tickets.enabled')) {
            $this->call(TicketingSeeder::class);
        }
    }
}
