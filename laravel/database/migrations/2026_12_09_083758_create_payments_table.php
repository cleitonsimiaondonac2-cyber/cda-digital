<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('quota_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method'); // mbway, transfer, cash, card, other
            $table->string('reference')->nullable(); // transaction reference
            $table->string('status')->default('declared'); // declared, confirmed, rejected
            $table->date('paid_on');
            $table->foreignId('declared_by')->constrained('users'); // member who declared
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete(); // admin who confirmed
            $table->timestampTz('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['quota_id', 'status']);
            $table->index(['declared_by', 'created_at']);
        });

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK (method IN ('mbway','transfer','cash','card','other'))");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('declared','confirmed','rejected'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};