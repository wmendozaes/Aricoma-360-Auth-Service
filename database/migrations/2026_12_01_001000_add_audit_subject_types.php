<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auth_audit_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('subject_user_id')->nullable()->change();
            $table->string('subject_type', 32)->default('user');
            $table->string('subject_id', 64)->nullable();
        });
    }

    public function down(): void
    {
        DB::table('auth_audit_logs')
            ->whereNull('subject_user_id')
            ->update(['subject_user_id' => DB::raw('actor_user_id')]);

        Schema::table('auth_audit_logs', function (Blueprint $table) {
            $table->dropColumn(['subject_type', 'subject_id']);
            $table->unsignedBigInteger('subject_user_id')->nullable(false)->change();
        });
    }
};
