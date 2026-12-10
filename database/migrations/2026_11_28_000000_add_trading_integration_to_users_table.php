<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('crm_customer_ref', 128)->nullable()->unique()->after('id');
            $table->string('keycloak_subject', 255)->nullable()->unique()->after('crm_customer_ref');
            $table->timestamp('keycloak_linked_at')->nullable()->after('keycloak_subject');
            $table->string('keycloak_invitation_token', 128)->nullable()->unique()->after('keycloak_linked_at');
            $table->timestamp('keycloak_invitation_expires_at')->nullable()->after('keycloak_invitation_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['crm_customer_ref']);
            $table->dropUnique(['keycloak_subject']);
            $table->dropColumn([
                'crm_customer_ref',
                'keycloak_subject',
                'keycloak_linked_at',
                'keycloak_invitation_token',
                'keycloak_invitation_expires_at',
            ]);
        });
    }
};
