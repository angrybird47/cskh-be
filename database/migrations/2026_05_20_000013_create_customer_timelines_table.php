<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_timelines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->timestamp('event_at')->index();
            $table->enum('type', ['booking', 'care', 'feedback', 'referral', 'insight'])->index();
            $table->string('action');
            $table->text('details')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'event_at']);
            $table->index(['type', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_timelines');
    }
};
