<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_instruments', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('provider_symbol');
            $table->string('currency_group');
            $table->string('currency_base');
            $table->string('currency_quote');
            $table->boolean('enabled')->default(false);
            $table->boolean('available')->default(true);
            $table->timestamps();

            $table->unique(['provider', 'provider_symbol']);
            $table->index(['provider', 'available', 'enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_instruments');
    }
};
