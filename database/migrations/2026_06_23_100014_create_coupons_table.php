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
            $table->string('code')->unique(); // the code customers type at checkout
            $table->string('description')->nullable();
            $table->enum('type', ['percent', 'fixed']); // percent: value is a %, fixed: value is an amount
            $table->decimal('value', 12, 2);
            $table->decimal('max_discount', 12, 2)->nullable(); // cap for percent coupons
            $table->decimal('min_order_amount', 12, 2)->nullable(); // minimum spend to qualify
            $table->unsignedInteger('usage_limit')->nullable(); // total redemptions allowed (null = unlimited)
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedInteger('usage_limit_per_customer')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
