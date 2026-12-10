<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('navigations')) {
            return;
        }

        Schema::create('navigations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->nullable();
            $table->string('name');
            $table->string('url');
            $table->string('type');
            $table->integer('footer_position')->nullable();
            $table->integer('header_position')->nullable();
            $table->boolean('status')->default(true);
            $table->longText('translate')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new LogicException('The navigation table cannot be safely rolled back after application writes.');
    }
};
