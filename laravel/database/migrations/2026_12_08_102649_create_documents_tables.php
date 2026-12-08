<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. document_categories
        Schema::create('document_categories', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();
        });

        // 2. documents
        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('category_id')->nullable()->constrained('document_categories')->nullOnDelete();
            $table->string('title');
            $table->string('reference')->nullable(); // numero
            $table->integer('year')->nullable();
            $table->string('issuer')->nullable(); // emissor
            $table->text('summary')->nullable();
            $table->string('status')->default('draft');
            $table->boolean('featured')->default(false);
            $table->timestampTz('curated_at')->nullable();
            $table->foreignId('curated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('source_ref')->nullable(); // ficheiro from documentos.json
            $table->text('legacy_ref')->nullable(); // ficheiro from dados.js curation
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE documents ADD CONSTRAINT documents_status_check CHECK (status IN ('draft','review','published','archived','restricted'))");
        DB::statement("CREATE INDEX documents_source_ref_index ON documents (source_ref) WHERE source_ref IS NOT NULL");
        DB::statement("CREATE INDEX documents_legacy_ref_index ON documents (legacy_ref) WHERE legacy_ref IS NOT NULL");
        DB::statement("CREATE INDEX documents_published_index ON documents (status) WHERE status = 'published'");

        // 3. document_versions
        Schema::create('document_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->integer('version_no');
            $table->string('status')->default('uploaded');
            $table->text('notes')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE document_versions ADD CONSTRAINT document_versions_status_check CHECK (status IN ('uploaded','ocr_pending','ocr_failed','ocr_done','approved'))");
        DB::statement("ALTER TABLE document_versions ADD CONSTRAINT document_versions_document_version_unique UNIQUE (document_id, version_no)");

        // 4. document_files
        Schema::create('document_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_version_id')->constrained('document_versions')->cascadeOnDelete();
            $table->string('storage_key')->unique(); // sha256/basename
            $table->char('checksum_sha256', 64)->unique();
            $table->string('mime_type');
            $table->bigInteger('size_bytes');
            $table->integer('page_count')->nullable();
            $table->string('original_filename');
            $table->timestampsTz();
        });

        // 5. ocr_jobs
        Schema::create('ocr_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_file_id')->constrained('document_files')->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->string('engine')->nullable(); // tesseract, etc.
            $table->text('error_message')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE ocr_jobs ADD CONSTRAINT ocr_jobs_status_check CHECK (status IN ('pending','running','succeeded','failed'))");
        DB::statement("CREATE INDEX ocr_jobs_pending_index ON ocr_jobs (status) WHERE status = 'pending'");

        // 6. document_texts
        Schema::create('document_texts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_file_id')->constrained('document_files')->cascadeOnDelete();
            $table->integer('page_no');
            $table->longText('content');
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE document_texts ADD CONSTRAINT document_texts_file_page_unique UNIQUE (document_file_id, page_no)");

        // 7. document_publications
        Schema::create('document_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('channel'); // public, restricted, etc.
            $table->timestampTz('published_at');
            $table->timestampTz('unpublished_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement("CREATE INDEX document_publications_document_published_index ON document_publications (document_id, published_at)");

        // 8. document_access_grants
        Schema::create('document_access_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('grantee_type'); // user, role
            $table->unsignedBigInteger('grantee_id');
            $table->string('permission'); // read, download
            $table->timestampTz('granted_at');
            $table->timestampTz('expires_at')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE document_access_grants ADD CONSTRAINT document_access_grants_unique UNIQUE (document_id, grantee_type, grantee_id)");
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_grants');
        Schema::dropIfExists('document_publications');
        Schema::dropIfExists('document_texts');
        Schema::dropIfExists('ocr_jobs');
        Schema::dropIfExists('document_files');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('document_categories');
    }
};