<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('role_authorization_limits', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->default(0);
            $table->string('action', 32);
            $table->decimal('maximum_percent', 7, 4)->nullable();
            $table->decimal('maximum_amount', 19, 6)->nullable();
            $table->decimal('maximum_quantity', 19, 6)->nullable();
            $table->timestamps();
            $table->unique(['role_id', 'branch_id', 'action'], 'role_limits_scope_unique');
            $table->index('branch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_authorization_limits');
    }
};
