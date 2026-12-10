<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNull('crm_customer_ref')
            ->select('id')
            ->orderBy('id')
            ->chunkById(500, function ($users) {
                foreach ($users as $user) {
                    DB::table('users')
                        ->where('id', $user->id)
                        ->whereNull('crm_customer_ref')
                        ->update(['crm_customer_ref' => (string) Str::uuid()]);
                }
            });
    }

    public function down(): void
    {
        // Stable external references are intentionally not removed.
    }
};
