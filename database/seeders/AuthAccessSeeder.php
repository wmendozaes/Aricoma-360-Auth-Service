<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthAccessSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'users.view' => ['Ver usuarios', 'users'],
            'users.create' => ['Crear usuarios', 'users'],
            'users.update' => ['Actualizar usuarios', 'users'],
            'users.delete' => ['Eliminar usuarios', 'users'],
            'users.activate' => ['Activar usuarios', 'users'],
            'users.deactivate' => ['Desactivar usuarios', 'users'],
            'users.branches.assign' => ['Asignar sucursales a usuarios', 'users'],
            'roles.view' => ['Ver roles', 'roles'],
            'roles.create' => ['Crear roles', 'roles'],
            'roles.update' => ['Actualizar roles', 'roles'],
            'roles.delete' => ['Eliminar roles', 'roles'],
            'roles.assign' => ['Asignar roles', 'roles'],
            'permissions.view' => ['Ver permisos', 'permissions'],
            'permissions.assign' => ['Asignar permisos', 'permissions'],
            'companies.view' => ['Consultar empresa', 'companies'],
            'companies.update' => ['Actualizar empresa', 'companies'],
            'branches.view' => ['Consultar sucursales', 'branches'],
            'branches.create' => ['Crear sucursales', 'branches'],
            'branches.update' => ['Actualizar sucursales', 'branches'],
            'branches.activate' => ['Activar sucursales', 'branches'],
            'branches.deactivate' => ['Desactivar sucursales', 'branches'],
            'warehouses.view' => ['Consultar almacenes', 'warehouses'],
            'warehouses.create' => ['Crear almacenes', 'warehouses'],
            'warehouses.update' => ['Actualizar almacenes', 'warehouses'],
            'warehouses.activate' => ['Activar almacenes', 'warehouses'],
            'warehouses.deactivate' => ['Desactivar almacenes', 'warehouses'],
            'products.view' => ['Ver productos', 'products'],
            'products.create' => ['Crear productos', 'products'],
            'products.update' => ['Actualizar productos', 'products'],
            'products.delete' => ['Eliminar productos', 'products'],
            'products.prices.view' => ['Consultar historial de precios', 'products'],
            'products.prices.manage' => ['Gestionar precios', 'products'],
            'products.costs.view' => ['Consultar historial de costos', 'products'],
            'products.costs.manage' => ['Gestionar costos', 'products'],
            'customers.view' => ['Consultar clientes', 'customers'],
            'customers.manage' => ['Administrar clientes', 'customers'],
            'customer_groups.manage' => ['Administrar grupos de clientes', 'customers'],
            'price_lists.view' => ['Ver listas de precios', 'price_lists'],
            'price_lists.create' => ['Crear listas de precios', 'price_lists'],
            'price_lists.update' => ['Actualizar listas de precios', 'price_lists'],
            'price_lists.delete' => ['Eliminar listas de precios', 'price_lists'],
            'price_lists.assign' => ['Asignar listas de precios', 'price_lists'],
            'price_lists.import' => ['Importar listas de precios', 'price_lists'],
            'price_lists.export' => ['Exportar listas de precios', 'price_lists'],
            'price_lists.bulk_update' => ['Actualizar precios masivamente', 'price_lists'],
            'price_lists.approve' => ['Aprobar listas de precios', 'price_lists'],
            'sales.view' => ['Ver ventas', 'sales'],
            'sales.create' => ['Registrar ventas', 'sales'],
            'sales.cancel' => ['Anular ventas', 'sales'],
            'sales.approve' => ['Aprobar ventas', 'sales'],
            'sales.discount' => ['Aplicar descuentos', 'sales'],
            'sales.return' => ['Procesar devoluciones', 'sales'],
            'cash.open' => ['Abrir cajas', 'cash'],
            'cash.close' => ['Cerrar cajas propias', 'cash'],
            'cash.close.any' => ['Cerrar cualquier caja', 'cash'],
            'cash.view.all' => ['Ver todas las cajas', 'cash'],
            'cash.reconcile' => ['Arqueo y conciliación de caja', 'cash'],
            'inventory.view' => ['Ver inventario', 'inventory'],
            'inventory.transfer' => ['Transferir inventario', 'inventory'],
            'inventory.approve' => ['Aprobar movimientos de inventario', 'inventory'],
            'inventory.adjust' => ['Ajustar inventario', 'inventory'],
            'purchases.create' => ['Registrar compras', 'purchases'],
            'purchases.approve' => ['Aprobar compras', 'purchases'],
            'purchases.cancel' => ['Cancelar compras', 'purchases'],
            'reports.view' => ['Ver reportes', 'reports'],
            'audit.view' => ['Consultar auditoría', 'audit'],
            'audit.export' => ['Exportar auditoría', 'audit'],
            'menus.view' => ['Consultar administración de menús', 'menus'],
            'menus.manage' => ['Administrar menús', 'menus'],
            'parameters.view' => ['Consultar parámetros del sistema', 'parameters'],
            'parameters.manage' => ['Administrar parámetros del sistema', 'parameters'],
            'currencies.view' => ['Consultar monedas', 'currencies'],
            'currencies.manage' => ['Administrar monedas', 'currencies'],
            'exchange_rates.view' => ['Consultar tipos de cambio', 'exchange_rates'],
            'exchange_rates.manage' => ['Administrar tipos de cambio', 'exchange_rates'],
        ];

        DB::transaction(function () use ($catalog): void {
            $permissions = [];

            foreach ($catalog as $code => [$name, $module]) {
                $permission = Permission::updateOrCreate(
                    ['code' => $code],
                    ['name' => $name, 'module' => $module, 'is_active' => true],
                );

                $permissions[] = $permission->getKey();
            }

            $superAdmin = Role::updateOrCreate(
                ['code' => 'SUPER_ADMIN'],
                [
                    'name' => 'Super administrador',
                    'description' => 'Rol de administración general del sistema.',
                    'is_system' => true,
                    'is_active' => true,
                ],
            );

            $superAdmin->permissions()->sync($permissions);
        });
    }
}
