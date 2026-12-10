<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_instruments', function (Blueprint $table) {
            $table->string('currency_group')->change();
            $table->string('currency_base')->change();
            $table->string('currency_quote')->change();
        });
    }

    public function down(): void
    {
        $hasLongValues = DB::table('market_instruments')
            ->whereRaw('CHAR_LENGTH(currency_group) > 10')
            ->orWhereRaw('CHAR_LENGTH(currency_base) > 10')
            ->orWhereRaw('CHAR_LENGTH(currency_quote) > 10')
            ->exists();

        if ($hasLongValues) {
            throw new \RuntimeException('Cannot shrink market instrument currency fields while longer provider values exist.');
        }

        Schema::table('market_instruments', function (Blueprint $table) {
            $table->string('currency_group', 10)->change();
            $table->string('currency_base', 10)->change();
            $table->string('currency_quote', 10)->change();
        });
    }
};
