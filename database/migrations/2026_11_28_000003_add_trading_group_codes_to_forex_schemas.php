<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forex_schemas', function (Blueprint $table) {
            $table->string('trading_demo_group_code', 64)->nullable();
            $table->string('trading_real_group_code', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('forex_schemas', function (Blueprint $table) {
            $table->dropColumn(['trading_demo_group_code', 'trading_real_group_code']);
        });
    }
};
