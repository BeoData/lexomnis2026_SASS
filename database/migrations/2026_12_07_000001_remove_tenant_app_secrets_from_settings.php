<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', ['tenant_app_url', 'tenant_app_api_token'])
            ->delete();
    }

    public function down(): void
    {
        // Secrets must not be restored to the database.
    }
};
