<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organs', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type');
            $table->timestampsTz();
        });

        Schema::create('organ_terms', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('organ_id')->constrained('organs')->cascadeOnDelete();
            $table->date('term_start');
            $table->date('term_end')->nullable();
            $table->string('status')->default('active');
            $table->timestampsTz();
            $table->unique(['organ_id', 'term_start']);
        });

        DB::statement("ALTER TABLE organ_terms ADD CONSTRAINT organ_terms_status_check CHECK (status IN ('planned','active','closed'))");
        DB::statement("ALTER TABLE organ_terms ADD CONSTRAINT organ_terms_dates_check CHECK (term_end IS NULL OR term_end >= term_start)");

        Schema::create('organ_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organ_term_id')->constrained('organ_terms')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('role');
            $table->date('started_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->timestampsTz();
            $table->unique(['organ_term_id', 'member_id', 'role']);
            $table->index(['member_id', 'started_on']);
        });

        DB::statement("ALTER TABLE organ_memberships ADD CONSTRAINT organ_memberships_dates_check CHECK (ended_on IS NULL OR started_on IS NULL OR ended_on >= started_on)");
    }

    public function down(): void
    {
        Schema::dropIfExists('organ_memberships');
        Schema::dropIfExists('organ_terms');
        Schema::dropIfExists('organs');
    }
};
