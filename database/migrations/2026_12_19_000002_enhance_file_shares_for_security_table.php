<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('file_shares', function (Blueprint $table) {
            if (! Schema::hasColumn('file_shares', 'token')) {
                $table->string('token', 64)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('file_shares', 'created_by')) {
                $table->uuid('created_by')->nullable()->after('file_id');
            }
            if (! Schema::hasColumn('file_shares', 'user_group_id')) {
                $table->uuid('user_group_id')->nullable()->after('email');
            }
            if (! Schema::hasColumn('file_shares', 'revoked_at')) {
                $table->timestamp('revoked_at')->nullable()->after('expires_at');
            }
            if (! Schema::hasColumn('file_shares', 'access_count')) {
                $table->unsignedInteger('access_count')->default(0)->after('revoked_at');
            }
            if (! Schema::hasColumn('file_shares', 'last_accessed_at')) {
                $table->timestamp('last_accessed_at')->nullable()->after('access_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('file_shares', function (Blueprint $table) {
            foreach (['token', 'created_by', 'user_group_id', 'revoked_at', 'access_count', 'last_accessed_at'] as $col) {
                if (Schema::hasColumn('file_shares', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
