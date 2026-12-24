<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')->where('code', 'sales.orders')->update(['label' => 'Ordenes de venta', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menus')->where('code', 'sales.orders')->update(['label' => 'Órdenes de venta', 'updated_at' => now()]);
    }
};
