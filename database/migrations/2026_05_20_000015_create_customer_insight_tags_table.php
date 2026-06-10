<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_insight_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('insight_id')->index();
            $table->enum('tag_type', ['personality', 'interest', 'delighter', 'concern', 'remember'])->index();
            $table->string('tag_value')->index();
            $table->timestamps();

            $table->unique(['insight_id', 'tag_type', 'tag_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_insight_tags');
    }
};
