<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')->where('code', 'customer_management')->update(['label' => 'Directorio', 'updated_at' => now()]);
        DB::table('menus')->where('code', 'order_management')->update(['label' => 'Órdenes', 'updated_at' => now()]);
        DB::table('menus')->where('code', 'sales.orders')->update(['label' => 'Órdenes de venta', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menus')->where('code', 'customer_management')->update(['label' => 'Gestion de clientes', 'updated_at' => now()]);
        DB::table('menus')->where('code', 'order_management')->update(['label' => 'Gestion de pedidos', 'updated_at' => now()]);
        DB::table('menus')->where('code', 'sales.orders')->update(['label' => 'Pedidos', 'updated_at' => now()]);
    }
};
