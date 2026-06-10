<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->unsignedInteger('chat_response_count')->default(0);
            $table->timestamp('last_chat_response_at')->nullable();
            $table->unsignedInteger('rebooking_count')->default(0);
            $table->timestamp('last_rebooking_at')->nullable();
            $table->unsignedInteger('positive_feedback_count')->default(0);
            $table->timestamp('last_positive_feedback_at')->nullable();
            $table->unsignedInteger('proactive_contact_count')->default(0);
            $table->timestamp('last_proactive_contact_at')->nullable();
            $table->unsignedInteger('return_usage_count')->default(0);
            $table->timestamp('last_return_usage_at')->nullable();
            $table->unsignedInteger('referral_count')->default(0);
            $table->timestamp('last_referral_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_outcomes');
    }
};
