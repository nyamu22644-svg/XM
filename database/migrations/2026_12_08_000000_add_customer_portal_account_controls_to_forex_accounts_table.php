<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forex_accounts', function (Blueprint $table) {
            $table->boolean('mpesa_limits_enabled')->default(false)->after('first_min_deposit_paid');
            $table->unsignedBigInteger('mpesa_minimum_amount')->nullable()->after('mpesa_limits_enabled');
            $table->unsignedBigInteger('mpesa_maximum_amount')->nullable()->after('mpesa_minimum_amount');
        });
    }

    public function down(): void
    {
        Schema::table('forex_accounts', function (Blueprint $table) {
            $table->dropColumn(['mpesa_limits_enabled', 'mpesa_minimum_amount', 'mpesa_maximum_amount']);
        });
    }
};
