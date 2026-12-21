<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            if (!Schema::hasColumn('folders', 'settings')) {
                $table->json('settings')->nullable()->after('description');
            }
            if (!Schema::hasColumn('folders', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('active_until');
            }
            if (!Schema::hasColumn('folders', 'is_inbox')) {
                $table->boolean('is_inbox')->default(false)->after('archived_at');
            }
        });

        Schema::table('files', function (Blueprint $table) {
            if (!Schema::hasColumn('files', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            if (Schema::hasColumn('folders', 'settings')) $table->dropColumn('settings');
            if (Schema::hasColumn('folders', 'archived_at')) $table->dropColumn('archived_at');
            if (Schema::hasColumn('folders', 'is_inbox')) $table->dropColumn('is_inbox');
        });
        Schema::table('files', function (Blueprint $table) {
            if (Schema::hasColumn('files', 'archived_at')) $table->dropColumn('archived_at');
        });
    }
};
