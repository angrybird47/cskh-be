<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_insights', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('recorded_by')->index();
            $table->timestamp('recorded_at')->index();
            $table->enum('source', ['booking', 'experience_feedback', 'periodic_checkin', 'life_observation'])->index();
            $table->unsignedTinyInteger('relationship_stage')->nullable()->index();
            $table->timestamps();

            $table->index(['customer_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_insights');
    }
};
