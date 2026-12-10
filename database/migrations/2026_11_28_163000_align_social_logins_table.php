<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('socials', function (Blueprint $table) {
            if (!Schema::hasColumn('socials', 'title')) {
                $table->string('title')->nullable();
            }

            if (!Schema::hasColumn('socials', 'description')) {
                $table->text('description')->nullable();
            }

            if (!Schema::hasColumn('socials', 'driver')) {
                $table->string('driver')->nullable();
            }

            if (!Schema::hasColumn('socials', 'client_id')) {
                $table->string('client_id')->nullable();
            }

            if (!Schema::hasColumn('socials', 'client_secret')) {
                $table->string('client_secret')->nullable();
            }

            if (!Schema::hasColumn('socials', 'redirect')) {
                $table->string('redirect')->nullable();
            }

            if (!Schema::hasColumn('socials', 'status')) {
                $table->boolean('status')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('socials', function (Blueprint $table) {
            foreach (['status', 'redirect', 'client_secret', 'client_id', 'driver', 'description', 'title'] as $column) {
                if (Schema::hasColumn('socials', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
