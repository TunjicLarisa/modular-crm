<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ticketing_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('event_id')
                ->constrained('ticketing_events')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity');

            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedBigInteger('total_cents');

            $table->timestamp('paid_at')->nullable();

            $table->string('fiscalization_status')
                ->default('pending');

            $table->string('fiscalization_receipt_number')
                ->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticketing_orders');
    }
};
