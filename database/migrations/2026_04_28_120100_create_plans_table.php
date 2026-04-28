<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_price_id')->nullable()->unique();
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('currency', 3)->default('usd');
            $table->enum('interval', ['month', 'year'])->default('month');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->unsignedInteger('api_call_limit')->default(0); // 0 = unlimited
            $table->unsignedBigInteger('ai_token_limit')->default(0); // 0 = unlimited
            $table->unsignedSmallInteger('seat_limit')->default(1);
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
