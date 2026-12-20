<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('e_forms', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->uuid('folder_id')->nullable()->index();
            $table->json('schema');
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('e_form_submissions', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('e_form_id')->index();
            $table->uuid('file_id')->nullable()->index();
            $table->json('data');
            $table->string('status', 30)->default('submitted');
            $table->uuid('submitted_by')->nullable();
            $table->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->string('name');
            $table->string('url', 500);
            $table->string('secret', 100);
            $table->json('events');
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('user_id')->index();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->json('scopes')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('document_signatures', function (Blueprint $table) {
            $table->uuid('id');
            $table->primary('id');
            $table->uuid('file_id')->index();
            $table->uuid('attachment_id')->nullable();
            $table->uuid('signer_id')->nullable();
            $table->string('signer_email')->nullable();
            $table->string('provider', 30)->default('internal');
            $table->string('signature_hash', 64);
            $table->timestamp('signed_at');
            $table->timestamps();
        });

        Schema::table('folders', function (Blueprint $table) {
            if (! Schema::hasColumn('folders', 'inbound_email')) {
                $table->string('inbound_email')->nullable()->unique()->after('path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            if (Schema::hasColumn('folders', 'inbound_email')) {
                $table->dropColumn('inbound_email');
            }
        });

        Schema::dropIfExists('document_signatures');
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('e_form_submissions');
        Schema::dropIfExists('e_forms');
    }
};
