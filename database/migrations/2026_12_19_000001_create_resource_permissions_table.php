<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_permissions', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->string('resource_type', 20); // 'folder' or 'file'
            $table->uuid('resource_id');
            $table->string('grantee_type', 20); // 'user' or 'group'
            $table->uuid('grantee_id');
            $table->string('permission', 40); // view, download, upload, edit, delete, manage_permission, manage_workflow
            $table->boolean('is_allowed')->default(true);
            $table->uuid('granted_by')->nullable();
            $table->timestamps();

            $table->index(['resource_type', 'resource_id'], 'rp_resource_idx');
            $table->index(['grantee_type', 'grantee_id'], 'rp_grantee_idx');
            $table->unique(
                ['resource_type', 'resource_id', 'grantee_type', 'grantee_id', 'permission'],
                'rp_unique_grant'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_permissions');
    }
};
