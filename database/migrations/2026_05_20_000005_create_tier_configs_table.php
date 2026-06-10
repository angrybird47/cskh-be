<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tier_configs', function (Blueprint $table) {
            $table->id();
            $table->decimal('average_bill_weight', 10, 6)->default(0.001);
            $table->unsignedInteger('order_count_weight')->default(50);
            $table->unsignedInteger('lifetime_weight')->default(100);
            $table->unsignedInteger('recency_weight')->default(20);
            $table->unsignedInteger('silver_threshold')->default(500);
            $table->unsignedInteger('gold_threshold')->default(1500);
            $table->unsignedInteger('platinum_threshold')->default(3000);
            $table->unsignedInteger('diamond_threshold')->default(4500);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tier_configs');
    }
};
