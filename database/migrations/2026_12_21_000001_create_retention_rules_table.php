<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('retention_rules')) {
            Schema::create('retention_rules', function (Blueprint $table) {
                $table->uuid('id');
                $table->primary('id');
                $table->uuid('folder_id')->nullable()->index();
                $table->string('name');
                $table->string('action', 30)->default('delete'); // review, archive, delete
                $table->unsignedInteger('after_days')->default(365);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_run_at')->nullable();
                $table->uuid('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('retention_logs')) {
            Schema::create('retention_logs', function (Blueprint $table) {
                $table->uuid('id');
                $table->primary('id');
                $table->uuid('retention_rule_id')->nullable()->index();
                $table->string('resource_type', 20);
                $table->uuid('resource_id');
                $table->string('action', 30);
                $table->text('notes')->nullable();
                $table->timestamp('executed_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('retention_logs');
        Schema::dropIfExists('retention_rules');
    }
};
