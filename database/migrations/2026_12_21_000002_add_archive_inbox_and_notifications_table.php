<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            if (! Schema::hasColumn('folders', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->index()->after('deleted_at');
            }
            if (! Schema::hasColumn('folders', 'is_inbox')) {
                $table->boolean('is_inbox')->default(false)->after('archived_at');
            }
        });

        Schema::table('files', function (Blueprint $table) {
            if (! Schema::hasColumn('files', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->index()->after('deleted_at');
            }
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->uuidMorphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            foreach (['archived_at', 'is_inbox'] as $col) {
                if (Schema::hasColumn('folders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('files', function (Blueprint $table) {
            if (Schema::hasColumn('files', 'archived_at')) {
                $table->dropColumn('archived_at');
            }
        });

        Schema::dropIfExists('notifications');
    }
};
