<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usage_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('metric', ['api_call', 'ai_tokens']);
            $table->unsignedBigInteger('quantity')->default(1);
            $table->string('endpoint')->nullable();
            $table->string('method', 8)->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('metered_at')->index();
            $table->timestamps();

            $table->index(['user_id', 'metric', 'metered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_records');
    }
};
