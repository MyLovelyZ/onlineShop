<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['qris', 'bank_transfer', 'e_wallet', 'credit_card']);
            $table->enum('payment_status', [
                'initialized', 'pending', 'settled', 'expired', 'failed', 'refunded',
            ])->default('initialized');
            $table->string('gateway')->nullable(); // midtrans / xendit
            $table->string('gateway_reference')->nullable(); // transaction id from the gateway
            $table->string('qr_code_url')->nullable(); // for QRIS
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
