<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('city');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('studios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('theme_name');
            $table->string('vibe_desc')->nullable();
            $table->unsignedInteger('base_price');
            $table->unsignedTinyInteger('capacity')->default(4);
            $table->unsignedSmallInteger('duration_minutes')->default(20);
            $table->timestamps();
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 30);
            $table->unsignedInteger('price');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 30)->unique();
            $table->foreignId('studio_id')->constrained('studios')->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->string('package_label')->default('Solo Basic');
            $table->unsignedInteger('package_price')->default(50000);
            $table->date('session_date');
            $table->string('session_slot', 30);
            $table->unsignedInteger('total_price');
            $table->boolean('is_ldr_gift')->default(false);
            $table->string('recipient_name')->nullable();
            $table->text('surprise_message')->nullable();
            $table->string('payment_proof')->nullable();
            $table->string('photo_gallery_url')->nullable();
            $table->string('status', 30)->default('waiting_verification');
            $table->timestamps();
        });

        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained('addons')->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('unit_price');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('studios');
        Schema::dropIfExists('branches');
    }
};