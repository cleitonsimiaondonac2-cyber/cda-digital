<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quota_cycles', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('due_date');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('draft'); // draft, open, closed
            $table->text('description')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE quota_cycles ADD CONSTRAINT quota_cycles_status_check CHECK (status IN ('draft','open','closed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('quota_cycles');
    }
};