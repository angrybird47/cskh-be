<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_process_trackings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->unsignedInteger('confirmation_count')->default(0);
            $table->timestamp('last_confirmation_at')->nullable();
            $table->unsignedInteger('personalization_count')->default(0);
            $table->timestamp('last_personalization_at')->nullable();
            $table->unsignedInteger('experience_check_count')->default(0);
            $table->timestamp('last_experience_check_at')->nullable();
            $table->unsignedInteger('nurturing_count')->default(0);
            $table->timestamp('last_nurturing_at')->nullable();
            $table->unsignedInteger('insight_update_count')->default(0);
            $table->timestamp('last_insight_update_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_process_trackings');
    }
};
