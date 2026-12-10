<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trading_account_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_forex_account_id')->constrained('forex_accounts')->cascadeOnDelete();
            $table->foreignId('destination_forex_account_id')->constrained('forex_accounts')->cascadeOnDelete();
            $table->decimal('amount', 20, 12);
            $table->string('currency', 3);
            $table->string('idempotency_key', 128);
            $table->string('status', 24)->default('pending');
            $table->string('trading_transfer_id', 128)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trading_account_transfers');
    }
};
