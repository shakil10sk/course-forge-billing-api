<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('stripe_coupon_id')->nullable()->unique();
            $table->string('stripe_promotion_code_id')->nullable()->unique();
            $table->unsignedSmallInteger('percent_off')->nullable();
            $table->unsignedInteger('amount_off_cents')->nullable();
            $table->string('currency', 3)->default('usd');
            $table->string('duration')->default('once'); // once|repeating|forever
            $table->unsignedSmallInteger('duration_in_months')->nullable();
            $table->timestamp('redeem_by')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
