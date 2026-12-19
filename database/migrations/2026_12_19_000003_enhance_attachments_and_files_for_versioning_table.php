<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            if (! Schema::hasColumn('attachments', 'version_number')) {
                $table->unsignedInteger('version_number')->default(1)->after('file_size');
            }
            if (! Schema::hasColumn('attachments', 'checksum')) {
                $table->string('checksum', 64)->nullable()->after('version_number');
            }
            if (! Schema::hasColumn('attachments', 'notes')) {
                $table->text('notes')->nullable()->after('checksum');
            }
            if (! Schema::hasColumn('attachments', 'is_current')) {
                $table->boolean('is_current')->default(false)->after('notes');
            }
        });

        Schema::table('files', function (Blueprint $table) {
            if (! Schema::hasColumn('files', 'locked_by')) {
                $table->uuid('locked_by')->nullable()->after('lock_status');
            }
            if (! Schema::hasColumn('files', 'locked_at')) {
                $table->timestamp('locked_at')->nullable()->after('locked_by');
            }
            if (! Schema::hasColumn('files', 'current_attachment_id')) {
                $table->uuid('current_attachment_id')->nullable()->after('folder_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            foreach (['version_number', 'checksum', 'notes', 'is_current'] as $col) {
                if (Schema::hasColumn('attachments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('files', function (Blueprint $table) {
            foreach (['locked_by', 'locked_at', 'current_attachment_id'] as $col) {
                if (Schema::hasColumn('files', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
