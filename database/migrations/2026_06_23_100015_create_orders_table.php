<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // human-friendly, e.g. INV-20260623-0001
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); // null = guest checkout
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code')->nullable(); // snapshot of the code applied
            $table->enum('status', [
                'pending_payment', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded',
            ])->default('pending_payment')->index();

            // money
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0); // total knocked off by the coupon
            $table->decimal('total_amount', 12, 2);

            // contact snapshot (covers guests + keeps history if the account changes)
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone')->nullable();

            // shipping address snapshot (immutable copy of where it actually shipped)
            $table->string('ship_recipient_name');
            $table->string('ship_phone');
            $table->string('ship_line1');
            $table->string('ship_line2')->nullable();
            $table->string('ship_city');
            $table->string('ship_province');
            $table->string('ship_postal_code');

            $table->text('notes')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
