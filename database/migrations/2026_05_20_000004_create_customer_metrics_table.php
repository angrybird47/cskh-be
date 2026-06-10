<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_metrics', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->unsignedInteger('order_count')->default(0)->index();
            $table->decimal('credit', 12, 2)->default(0)->index();
            $table->decimal('average_bill', 12, 2)->default(0);
            $table->unsignedInteger('frequency')->default(0);
            $table->timestamp('frequency_at')->nullable()->useCurrent();
            $table->date('first_order_at')->nullable();
            $table->timestamp('last_order_at')->nullable()->useCurrent()->index();
            $table->enum('tier', ['silver', 'gold', 'platinum', 'diamond'])->default('silver')->index();
            $table->unsignedTinyInteger('relationship_stage')->default(1)->index();
            $table->unsignedInteger('interaction_count')->default(0);
            $table->decimal('cancel_rate', 5, 2)->default(0);
            $table->decimal('return_rate', 5, 2)->default(0);
            $table->unsignedInteger('referral_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_metrics');
    }
};
