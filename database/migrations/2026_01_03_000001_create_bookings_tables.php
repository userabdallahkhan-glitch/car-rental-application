<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_name');
            $table->string('guest_email')->index();
            $table->string('guest_phone', 30);
            $table->string('service_type', 20)->index();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->dateTime('pickup_at')->index();
            $table->dateTime('return_at')->index();
            $table->foreignId('pickup_location_id')->constrained('locations');
            $table->foreignId('drop_location_id')->constrained('locations');
            $table->string('chauffeur_address')->nullable();
            $table->foreignId('insurance_id')->nullable()->constrained('insurance_plans')->nullOnDelete();
            $table->unsignedInteger('base_amount')->default(0);
            $table->unsignedInteger('insurance_amount')->default(0);
            $table->unsignedInteger('addons_amount')->default(0);
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('vat_amount')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->unsignedBigInteger('coupon_id')->nullable()->index();
            $table->string('status', 30)->default('pending_payment')->index();
            $table->string('payment_status', 30)->default('unpaid')->index();
            $table->string('payment_method', 30)->nullable();
            $table->unsignedInteger('refund_amount')->default(0);
            $table->unsignedTinyInteger('modified_count')->default(0);
            $table->dateTime('expires_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price_per_day')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->timestamps();
        });

        Schema::create('booking_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('action', 60);
            $table->text('note')->nullable();
            $table->foreignId('by_user')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_logs');
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('bookings');
    }
};
