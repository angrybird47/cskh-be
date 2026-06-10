<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->boolean('positive_feedback')->default(false);
            $table->boolean('recognized_as_assistant')->default(false);
            $table->boolean('customer_initiated_contact')->default(false);
            $table->boolean('repeat_booking')->default(false);
            $table->boolean('referred_others')->default(false);
            $table->boolean('became_advocate')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_outcomes');
    }
};
