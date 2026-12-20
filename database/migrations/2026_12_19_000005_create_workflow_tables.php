<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_templates', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->string('name');
            $table->string('type', 30)->default('approval'); // approval, review, acknowledgement
            $table->uuid('folder_id')->nullable()->index();
            $table->string('resolution_rule', 40)->default('serial');
            $table->json('steps')->nullable();
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_instances', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('template_id')->nullable()->index();
            $table->uuid('file_id')->index();
            $table->uuid('folder_id')->nullable()->index();
            $table->string('type', 30)->default('approval');
            $table->string('status', 30)->default('in_progress')->index();
            $table->string('resolution_rule', 40)->default('serial');
            $table->uuid('started_by')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_tasks', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('instance_id')->index();
            $table->unsignedInteger('step_order')->default(1);
            $table->string('step_name')->nullable();
            $table->uuid('assignee_id')->nullable()->index();
            $table->string('assignee_email')->nullable();
            $table->string('action_type', 30)->default('approval'); // approval, review, acknowledgement
            $table->string('status', 30)->default('waiting')->index(); // waiting, pending, approved, rejected, acknowledged, skipped
            $table->string('decision', 30)->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_tasks');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_templates');
    }
};
