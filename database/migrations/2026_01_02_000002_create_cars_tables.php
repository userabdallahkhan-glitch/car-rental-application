<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('model_year');
            $table->unsignedTinyInteger('seats')->default(5);
            $table->string('transmission', 30)->default('Automatic');
            $table->string('fuel', 30)->default('Petrol');
            $table->string('plate_no', 30)->unique();
            $table->json('description')->nullable();
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->string('status', 20)->default('available')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('car_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->string('service_type', 20);
            $table->unsignedInteger('hourly')->default(0);
            $table->unsignedInteger('daily')->default(0);
            $table->unsignedInteger('weekly')->default(0);
            $table->unsignedInteger('deposit')->default(0);
            $table->timestamps();

            $table->unique(['car_id', 'service_type']);
        });

        Schema::create('car_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_images');
        Schema::dropIfExists('car_prices');
        Schema::dropIfExists('cars');
    }
};
