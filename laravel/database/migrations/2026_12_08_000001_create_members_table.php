<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('member_number')->unique();
            $table->string('license_number')->nullable()->index();
            $table->string('full_name');
            $table->string('status');
            $table->date('joined_on')->nullable();
            $table->string('data_quality_flag')->nullable();
            $table->text('source_ref')->nullable();
            $table->text('legacy_ref')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE members ADD CONSTRAINT members_status_check CHECK (status IN ('pending','active','suspended','inactive','deceased'))");
        DB::statement("CREATE INDEX members_legacy_ref_index ON members (legacy_ref) WHERE legacy_ref IS NOT NULL");
        DB::statement("CREATE INDEX members_source_ref_index ON members (source_ref) WHERE source_ref IS NOT NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
