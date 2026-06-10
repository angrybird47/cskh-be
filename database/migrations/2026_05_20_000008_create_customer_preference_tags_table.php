<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_preference_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->enum('tag_type', ['preferred_vibe', 'favorite_food', 'must_have', 'pain_point', 'booking_for'])->index();
            $table->string('tag_value')->index();
            $table->timestamps();

            $table->unique(['customer_id', 'tag_type', 'tag_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_preference_tags');
    }
};
