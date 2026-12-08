<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('reason')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('changed_at');
            $table->index(['member_id', 'changed_at']);
        });

        DB::statement("ALTER TABLE member_status_history ADD CONSTRAINT member_status_history_to_status_check CHECK (to_status IN ('pending','active','suspended','inactive','deceased'))");
        DB::statement("ALTER TABLE member_status_history ADD CONSTRAINT member_status_history_from_status_check CHECK (from_status IS NULL OR from_status IN ('pending','active','suspended','inactive','deceased'))");

        Schema::create('delegations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('scope');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['member_id', 'valid_from']);
        });

        DB::statement("ALTER TABLE delegations ADD CONSTRAINT delegations_validity_check CHECK (valid_until IS NULL OR valid_until >= valid_from)");
    }

    public function down(): void
    {
        Schema::dropIfExists('delegations');
        Schema::dropIfExists('member_status_history');
    }
};
