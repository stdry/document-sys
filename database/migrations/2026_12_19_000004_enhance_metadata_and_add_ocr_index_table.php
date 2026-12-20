<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metadatas', function (Blueprint $table) {
            if (! Schema::hasColumn('metadatas', 'field_type')) {
                $table->string('field_type', 30)->default('text')->after('data_type');
            }
            if (! Schema::hasColumn('metadatas', 'options')) {
                $table->text('options')->nullable()->after('field_type');
            }
            if (! Schema::hasColumn('metadatas', 'is_required')) {
                $table->boolean('is_required')->default(false)->after('options');
            }
            if (! Schema::hasColumn('metadatas', 'scope_type')) {
                $table->string('scope_type', 30)->default('global')->after('is_required');
            }
            if (! Schema::hasColumn('metadatas', 'scope_value')) {
                $table->string('scope_value', 100)->nullable()->after('scope_type');
            }
        });

        Schema::table('files', function (Blueprint $table) {
            if (! Schema::hasColumn('files', 'document_number')) {
                $table->string('document_number', 100)->nullable()->index()->after('name');
            }
            if (! Schema::hasColumn('files', 'ocr_status')) {
                $table->string('ocr_status', 20)->default('pending')->index()->after('status');
            }
            if (! Schema::hasColumn('files', 'ocr_text')) {
                $table->longText('ocr_text')->nullable()->after('ocr_status');
            }
            if (! Schema::hasColumn('files', 'ocr_indexed_at')) {
                $table->timestamp('ocr_indexed_at')->nullable()->after('ocr_text');
            }
            if (! Schema::hasColumn('files', 'ocr_error')) {
                $table->text('ocr_error')->nullable()->after('ocr_indexed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('metadatas', function (Blueprint $table) {
            foreach (['field_type', 'options', 'is_required', 'scope_type', 'scope_value'] as $col) {
                if (Schema::hasColumn('metadatas', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('files', function (Blueprint $table) {
            foreach (['document_number', 'ocr_status', 'ocr_text', 'ocr_indexed_at', 'ocr_error'] as $col) {
                if (Schema::hasColumn('files', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
