<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')->where('code', 'order_management')->update(['label' => 'Pedidos', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menus')->where('code', 'order_management')->update(['label' => 'Órdenes', 'updated_at' => now()]);
    }
};
