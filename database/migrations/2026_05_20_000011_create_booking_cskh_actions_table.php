<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_cskh_actions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->boolean('sent_confirmation')->default(false);
            $table->boolean('sent_menu_info')->default(false);
            $table->boolean('provided_recommendation')->default(false);
            $table->boolean('personalized_opening')->default(false);
            $table->boolean('introduced_role')->default(false);
            $table->boolean('asked_beyond_booking')->default(false);
            $table->boolean('set_expectation')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_cskh_actions');
    }
};
