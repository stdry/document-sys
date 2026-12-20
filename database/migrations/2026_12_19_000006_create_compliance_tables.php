<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_numbering_rules', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('folder_id')->nullable()->index();
            $table->string('file_type', 20)->nullable()->index();
            $table->string('prefix', 40)->default('DOC');
            $table->string('date_format', 20)->default('Ym');
            $table->string('separator', 5)->default('-');
            $table->unsignedTinyInteger('padding')->default(4);
            $table->unsignedInteger('next_counter')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('document_watchers', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('user_id')->index();
            $table->string('resource_type', 20); // file, folder
            $table->uuid('resource_id');
            $table->timestamps();

            $table->unique(['user_id', 'resource_type', 'resource_id'], 'dw_unique_watch');
        });

        Schema::create('document_reminders', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('user_id')->nullable()->index();
            $table->uuid('file_id')->nullable()->index();
            $table->uuid('folder_id')->nullable()->index();
            $table->string('title');
            $table->timestamp('remind_at')->index();
            $table->string('recurrence', 20)->default('none'); // none, daily, weekly, monthly
            $table->string('status', 20)->default('pending')->index(); // pending, sent, dismissed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_reminders');
        Schema::dropIfExists('document_watchers');
        Schema::dropIfExists('document_numbering_rules');
    }
};
