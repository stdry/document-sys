<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('folder_metadata')) {
            Schema::create('folder_metadata', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('folder_id')->index();
                $table->unsignedBigInteger('metadata_id')->index();
                $table->boolean('is_required')->default(false);
                $table->boolean('inherit_to_children')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['folder_id', 'metadata_id']);
            });
        }

        if (!Schema::hasTable('folder_view_preferences')) {
            Schema::create('folder_view_preferences', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->index();
                $table->uuid('folder_id')->nullable()->index(); // null = root/all folders
                $table->string('view_mode', 10)->default('list');
                $table->json('columns')->nullable();
                $table->json('sort')->nullable();
                $table->unsignedInteger('per_page')->default(25);
                $table->timestamps();

                $table->unique(['user_id', 'folder_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('folder_view_preferences');
        Schema::dropIfExists('folder_metadata');
    }
};
