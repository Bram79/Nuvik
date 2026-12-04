<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One free picture per model, from Wikimedia Commons. Only visible after a person approved it in the admin.
        Schema::create('model_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_model_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->string('author')->nullable();
            $table->string('license', 60);
            $table->string('license_url', 500)->nullable();
            $table->string('source_url', 500);
            $table->boolean('approved')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_photos');
    }
};
