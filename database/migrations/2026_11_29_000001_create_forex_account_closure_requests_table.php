<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forex_account_closure_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('forex_account_id')->constrained('forex_accounts')->cascadeOnDelete();
            $table->string('status', 24)->default('pending');
            $table->string('reason', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['forex_account_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forex_account_closure_requests');
    }
};
