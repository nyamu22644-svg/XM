<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forex_accounts', function (Blueprint $table) {
            $table->uuid('trading_account_id')->nullable()->unique()->after('login');
            $table->string('trading_account_number', 64)->nullable()->after('trading_account_id');
            $table->string('trading_environment', 16)->nullable()->after('trading_account_number');
            $table->string('trading_platform_status', 32)->nullable()->after('trading_environment');
        });
    }

    public function down(): void
    {
        Schema::table('forex_accounts', function (Blueprint $table) {
            $table->dropUnique(['trading_account_id']);
            $table->dropColumn([
                'trading_account_id',
                'trading_account_number',
                'trading_environment',
                'trading_platform_status',
            ]);
        });
    }
};
