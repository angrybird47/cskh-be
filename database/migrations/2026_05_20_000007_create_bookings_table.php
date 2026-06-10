<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('venue_id')->nullable()->index();
            $table->date('booking_date')->index();
            $table->time('booking_time')->nullable();
            $table->unsignedInteger('guests')->default(2);
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->text('customer_request')->nullable();
            $table->text('consultant_advice')->nullable();
            $table->text('working_note')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'no_show'])->default('pending')->index();
            $table->timestamps();

            $table->index(['customer_id', 'booking_date']);
            $table->index(['status', 'booking_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
