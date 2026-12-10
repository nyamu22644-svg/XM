<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('email_templates', 'is_disclaimer')) {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->boolean('is_disclaimer')->default(0)->after('company_info');
            });
        }

        if (!Schema::hasColumn('email_templates', 'is_risk_warning')) {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->boolean('is_risk_warning')->default(0)->after('is_disclaimer');
            });
        }

        if (!Schema::hasColumn('email_templates', 'use_custom_html')) {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->boolean('use_custom_html')->default(0)->after('is_risk_warning');
            });
        }

        if (!Schema::hasColumn('email_templates', 'custom_html_content')) {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->longText('custom_html_content')->nullable()->after('use_custom_html');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $columns = array_filter(['use_custom_html', 'custom_html_content'], function ($column) {
            return Schema::hasColumn('email_templates', $column);
        });

        if (!$columns) {
            return;
        }

        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn($columns);
        });
    }
};
