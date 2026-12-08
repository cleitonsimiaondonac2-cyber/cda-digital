<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->char('public_id', 26)->nullable()->unique()->after('id');
            $table->foreignId('member_id')->nullable()->unique()->after('public_id')->constrained('members')->nullOnDelete();
            $table->string('status')->default('invited')->after('remember_token');
            $table->timestampTz('last_login_at')->nullable()->after('status');
        });

        DB::table('users')->whereNull('public_id')->orderBy('id')->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update(['public_id' => (string) Str::ulid()]);
        });

        DB::statement('ALTER TABLE users ALTER COLUMN public_id SET NOT NULL');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('invited','active','disabled'))");
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('member_id');
            $table->dropColumn(['public_id', 'status', 'last_login_at']);
        });
    }
};
