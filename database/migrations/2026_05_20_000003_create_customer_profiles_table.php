<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->date('birthday')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->index();
            $table->string('occupation')->nullable()->index();
            $table->string('company')->nullable()->index();
            $table->string('area')->nullable()->index();
            $table->string('behavior_group')->nullable()->index();
            $table->string('device')->nullable()->index();
            $table->string('time_preference')->nullable();
            $table->json('venue_types')->nullable();
            $table->string('group_size')->nullable();
            $table->string('advance_booking')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_profiles');
    }
};
