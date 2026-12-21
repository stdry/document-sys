<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('folder_shares')) {
            Schema::create('folder_shares', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('token', 100)->nullable()->unique();
                $table->uuid('folder_id');
                $table->uuid('created_by')->nullable();
                $table->boolean('by_link')->default(false);
                $table->string('email')->nullable();
                $table->uuid('user_group_id')->nullable();
                $table->string('role')->default('Preview'); // Preview, Download, Viewer, Editor
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedInteger('access_count')->default(0);
                $table->timestamp('last_accessed_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('folder_id')->references('id')->on('folders')->cascadeOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->index(['folder_id', 'by_link']);
            });
        }

        if (!Schema::hasTable('retention_rules')) {
            Schema::create('retention_rules', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('folder_id')->nullable();
                $table->string('scope_type')->default('folder'); // folder/global
                $table->string('name')->nullable();
                $table->string('action')->default('review'); // review/archive/delete
                $table->unsignedInteger('after_days')->default(30);
                $table->string('basis')->default('updated_at'); // updated_at/created_at/due_date/metadata_date
                $table->string('metadata_field')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_run_at')->nullable();
                $table->uuid('created_by')->nullable();
                $table->timestamps();

                $table->foreign('folder_id')->references('id')->on('folders')->cascadeOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('retention_logs')) {
            Schema::create('retention_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('retention_rule_id')->nullable();
                $table->uuid('file_id')->nullable();
                $table->uuid('folder_id')->nullable();
                $table->string('action');
                $table->string('status')->default('done'); // done/failed/skipped
                $table->text('message')->nullable();
                $table->timestamp('executed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('retention_logs');
        Schema::dropIfExists('retention_rules');
        Schema::dropIfExists('folder_shares');
    }
};
