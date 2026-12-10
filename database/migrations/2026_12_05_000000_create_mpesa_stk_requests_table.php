<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mpesa_stk_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id')->unique();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('forex_account_id')->index();
            $table->string('external_reference')->unique();
            $table->string('provider_reference')->nullable()->index();
            $table->string('checkout_request_id')->nullable();
            $table->string('phone', 20);
            $table->decimal('amount', 14, 2);
            $table->decimal('credit_amount', 14, 2);
            $table->string('status', 20)->index();
            $table->json('response_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_stk_requests');
    }
};
