<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthAccessSeeder extends Seeder
{
    public static function permissionCatalog(): array
    {
        return [
            'users.view' => ['Ver usuarios', 'users'],
            'users.create' => ['Crear usuarios', 'users'],
            'users.update' => ['Actualizar usuarios', 'users'],
            'users.password.reset' => ['Restablecer contraseñas de usuarios', 'users'],
            'users.delete' => ['Eliminar usuarios', 'users'],
            'users.activate' => ['Activar usuarios', 'users'],
            'users.deactivate' => ['Desactivar usuarios', 'users'],
            'users.branches.assign' => ['Asignar sucursales a usuarios', 'users'],
            'roles.view' => ['Ver roles', 'roles'],
            'roles.create' => ['Crear roles', 'roles'],
            'roles.update' => ['Actualizar roles', 'roles'],
            'roles.activate' => ['Activar roles', 'roles'],
            'roles.deactivate' => ['Bloquear roles', 'roles'],
            'roles.delete' => ['Eliminar roles', 'roles'],
            'roles.super_admin.assign' => ['Asignar super administrador', 'roles'],
            'roles.super_admin.manage' => ['Modificar super administrador', 'roles'],
            'permissions.create' => ['Crear permisos', 'permissions'],
            'permissions.update' => ['Actualizar permisos', 'permissions'],
            'permissions.delete' => ['Desactivar permisos', 'permissions'],
            'roles.assign' => ['Asignar roles', 'roles'],
            'roles.super_admin.assign' => ['Asignar super administrador', 'roles'],
            'roles.super_admin.manage' => ['Modificar super administrador', 'roles'],
            'permissions.create' => ['Crear permisos', 'permissions'],
            'permissions.update' => ['Actualizar permisos', 'permissions'],
            'permissions.delete' => ['Desactivar permisos', 'permissions'],
            'roles.super_admin.assign' => ['Asignar el rol super administrador', 'roles'],
            'roles.super_admin.manage' => ['Modificar el rol super administrador', 'roles'],
            'permissions.create' => ['Crear permisos', 'permissions'],
            'permissions.update' => ['Actualizar permisos', 'permissions'],
            'permissions.delete' => ['Desactivar permisos', 'permissions'],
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
            'products.activate' => ['Activar productos', 'products'],
            'products.deactivate' => ['Bloquear productos', 'products'],
            'products.delete' => ['Eliminar productos', 'products'],
            'product_categories.view' => ['Consultar categorías', 'products'],
            'product_categories.create' => ['Crear categorías', 'products'],
            'product_categories.update' => ['Editar categorías', 'products'],
            'product_categories.activate' => ['Activar categorías', 'products'],
            'product_categories.deactivate' => ['Bloquear categorías', 'products'],
            'product_brands.view' => ['Consultar marcas', 'products'],
            'product_brands.create' => ['Crear marcas', 'products'],
            'product_brands.update' => ['Editar marcas', 'products'],
            'product_brands.activate' => ['Activar marcas', 'products'],
            'product_brands.deactivate' => ['Bloquear marcas', 'products'],
            'units_of_measure.view' => ['Consultar unidades de medida', 'products'],
            'units_of_measure.create' => ['Crear unidades de medida', 'products'],
            'units_of_measure.update' => ['Editar unidades de medida', 'products'],
            'units_of_measure.activate' => ['Activar unidades de medida', 'products'],
            'units_of_measure.deactivate' => ['Bloquear unidades de medida', 'products'],
            'products.prices.view' => ['Consultar historial de precios', 'products'],
            'products.prices.manage' => ['Gestionar precios', 'products'],
            'products.prices.create' => ['Registrar precios', 'products'],
            'products.prices.update' => ['Editar precios', 'products'],
            'products.prices.activate' => ['Activar precios', 'products'],
            'products.prices.deactivate' => ['Bloquear precios', 'products'],
            'products.costs.view' => ['Consultar historial de costos', 'products'],
            'products.costs.manage' => ['Gestionar costos', 'products'],
            'customers.view' => ['Consultar clientes', 'customers'],
            'customers.create' => ['Crear clientes', 'customers'],
            'customers.update' => ['Actualizar clientes', 'customers'],
            'customers.activate' => ['Activar clientes', 'customers'],
            'customers.deactivate' => ['Bloquear clientes', 'customers'],
            'customers.manage' => ['Administrar clientes', 'customers'],
            'customer_groups.manage' => ['Administrar grupos de clientes', 'customers'],
            'customer_groups.view' => ['Consultar grupos de clientes', 'customer_groups'],
            'customer_groups.create' => ['Crear grupos de clientes', 'customer_groups'],
            'customer_groups.update' => ['Actualizar grupos de clientes', 'customer_groups'],
            'customer_groups.activate' => ['Activar grupos de clientes', 'customer_groups'],
            'customer_groups.deactivate' => ['Bloquear grupos de clientes', 'customer_groups'],
            'suppliers.view' => ['Consultar proveedores', 'suppliers'],
            'suppliers.create' => ['Crear proveedores', 'suppliers'],
            'suppliers.update' => ['Actualizar proveedores', 'suppliers'],
            'suppliers.activate' => ['Activar proveedores', 'suppliers'],
            'suppliers.deactivate' => ['Bloquear proveedores', 'suppliers'],
            'price_lists.view' => ['Ver listas de precios', 'price_lists'],
            'price_lists.create' => ['Crear listas de precios', 'price_lists'],
            'price_lists.update' => ['Actualizar listas de precios', 'price_lists'],
            'price_lists.activate' => ['Activar listas de precios', 'price_lists'],
            'price_lists.deactivate' => ['Bloquear listas de precios', 'price_lists'],
            'price_lists.delete' => ['Eliminar listas de precios', 'price_lists'],
            'price_lists.assign' => ['Asignar listas de precios', 'price_lists'],
            'price_lists.import' => ['Importar listas de precios', 'price_lists'],
            'price_lists.export' => ['Exportar listas de precios', 'price_lists'],
            'price_lists.bulk_update' => ['Actualizar precios masivamente', 'price_lists'],
            'price_lists.approve' => ['Aprobar listas de precios', 'price_lists'],
            'sales.view' => ['Ver ventas', 'sales'],
            'sales.view.branch' => ['Ver todas las ventas de la sucursal', 'sales'],
            'sales.invoices.view' => ['Consultar facturas de venta', 'sales'],
            'sales.invoices.issue' => ['Emitir facturas internas de venta', 'sales'],
            'receivables.view' => ['Consultar cuentas por cobrar', 'sales'],
            'receivables.create' => ['Crear cuentas por cobrar', 'sales'],
            'receivables.update' => ['Editar cuentas por cobrar', 'sales'],
            'receivables.activate' => ['Activar cuentas por cobrar', 'sales'],
            'receivables.block' => ['Bloquear cuentas por cobrar', 'sales'],
            'receivables.pay' => ['Registrar cobros de cuentas por cobrar', 'sales'],
            'sales.create' => ['Registrar ventas', 'sales'],
            'sales.quotes.view' => ['Consultar cotizaciones de venta', 'sales'],
            'sales.quotes.create' => ['Crear cotizaciones de venta', 'sales'],
            'sales.quotes.update' => ['Editar cotizaciones de venta', 'sales'],
            'sales.quotes.return' => ['Retornar cotizaciones de venta canceladas', 'sales'],
            'sales.quotes.cancel' => ['Cancelar cotizaciones de venta', 'sales'],
            'sales.orders.view' => ['Consultar pedidos de venta', 'sales'],
            'sales.orders.create' => ['Crear pedidos de venta', 'sales'],
            'sales.orders.update' => ['Editar pedidos de venta', 'sales'],
            'sales.orders.return' => ['Retornar pedidos de venta cancelados', 'sales'],
            'sales.orders.cancel' => ['Cancelar pedidos de venta', 'sales'],
            'sales.deliveries.view' => ['Consultar despachos y entregas', 'sales'],
            'sales.deliveries.create' => ['Crear despachos y entregas', 'sales'],
            'sales.returns.view' => ['Consultar devoluciones de venta', 'sales'],
            'sales.returns.create' => ['Crear devoluciones de venta', 'sales'],
            'sales.returns.update' => ['Editar borradores de devolucion', 'sales'],
            'sales.returns.activate' => ['Procesar devoluciones de venta', 'sales'],
            'sales.returns.block' => ['Cancelar borradores de devolucion', 'sales'],
            'sales.returns.restock' => ['Retornar productos de devolucion al inventario', 'sales'],
            'sales.returns.damaged' => ['Retirar productos devueltos como danados', 'sales'],
            'sales.cancel' => ['Anular ventas', 'sales'],
            'sales.approve' => ['Aprobar ventas', 'sales'],
            'sales.discount' => ['Aplicar descuentos', 'sales'],
            'sales.authorize_discount' => ['Autorizar descuentos excepcionales', 'sales'],
            'sales.authorize_cancel' => ['Autorizar anulaciones excepcionales', 'sales'],
            'sales.credit.limit' => ['Administrar límites de crédito', 'sales'],
            'sales.return' => ['Procesar devoluciones', 'sales'],
            'sales.authorize_discount' => ['Autorizar descuentos excepcionales', 'sales'],
            'sales.authorize_cancel' => ['Autorizar anulaciones excepcionales', 'sales'],
            'sales.credit.limit' => ['Administrar límites de crédito', 'sales'],
            'sales.authorize_discount' => ['Autorizar descuentos fuera del límite', 'sales'],
            'sales.authorize_cancel' => ['Autorizar anulaciones fuera del límite', 'sales'],
            'inventory.authorize_adjustment' => ['Autorizar ajustes fuera del límite', 'inventory'],
            'cash.authorize_reconcile' => ['Autorizar diferencias de arqueo', 'cash'],
            'sales.credit.limit' => ['Administrar límites de crédito', 'sales'],
            'cash.open' => ['Abrir cajas', 'cash'],
            'cash.registers.view' => ['Consultar cajas registradoras', 'cash'],
            'cash.registers.create' => ['Crear cajas registradoras', 'cash'],
            'cash.registers.update' => ['Editar cajas registradoras', 'cash'],
            'cash.registers.activate' => ['Activar cajas registradoras', 'cash'],
            'cash.registers.deactivate' => ['Bloquear cajas registradoras', 'cash'],
            'cash.close' => ['Cerrar cajas propias', 'cash'],
            'cash.close.any' => ['Cerrar cualquier caja', 'cash'],
            'cash.view.all' => ['Ver todas las cajas', 'cash'],
            'cash.authorize_reconcile' => ['Autorizar diferencias de caja', 'cash'],
            'cash.reconcile' => ['Arqueo y conciliación de caja', 'cash'],
            'cash.authorize_reconcile' => ['Autorizar diferencias de caja', 'cash'],
            'inventory.view' => ['Ver inventario', 'inventory'],
            'inventory.transfer' => ['Transferir inventario', 'inventory'],
            'inventory.transfer.request' => ['Solicitar transferencias entre almacenes', 'inventory'],
            'inventory.transfer.send' => ['Enviar transferencias entre almacenes', 'inventory'],
            'inventory.transfer.confirm' => ['Confirmar recepcion de transferencias', 'inventory'],
            'inventory.transfer.reject' => ['Rechazar transferencias entre almacenes', 'inventory'],
            'inventory.transfer.update' => ['Editar solicitudes de transferencia entre almacenes', 'inventory'],
            'inventory.approve' => ['Aprobar movimientos de inventario', 'inventory'],
            'inventory.authorize_adjustment' => ['Autorizar ajustes excepcionales', 'inventory'],
            'inventory.adjust' => ['Ajustar inventario', 'inventory'],
            'inventory.authorize_adjustment' => ['Autorizar ajustes excepcionales', 'inventory'],
            ...PurchaseAccessSeeder::PERMISSIONS,
            'purchases.create' => ['Registrar compras', 'purchases'],
            'payables.view' => ['Consultar cuentas por pagar', 'purchases'],
            'payables.pay' => ['Registrar pagos de cuentas por pagar', 'purchases'],
            'payables.create' => ['Crear cuentas por pagar', 'purchases'],
            'payables.update' => ['Editar cuentas por pagar', 'purchases'],
            'payables.activate' => ['Activar cuentas por pagar', 'purchases'],
            'payables.block' => ['Bloquear cuentas por pagar', 'purchases'],
            'purchases.update' => ['Actualizar compras', 'purchases'],
            'purchases.approve' => ['Aprobar compras', 'purchases'],
            'purchases.cancel' => ['Cancelar compras', 'purchases'],
            'purchase_receipts.view' => ['Consultar recepciones de compra', 'purchases'],
            'purchase_receipts.create' => ['Crear recepciones de compra', 'purchases'],
            'purchase_receipts.update' => ['Editar recepciones de compra', 'purchases'],
            'purchase_receipts.activate' => ['Activar recepciones de compra', 'purchases'],
            'purchase_receipts.block' => ['Bloquear recepciones de compra', 'purchases'],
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
    }

    public function run(): void
    {
        DB::transaction(function (): void {
            $catalog = self::permissionCatalog();
            foreach (DefaultBusinessRolesSeeder::EXTRA_PERMISSIONS as $code => $permission) {
                $catalog[$code] ??= $permission;
            }
            foreach (DefaultBusinessRolesSeeder::DELETE_PERMISSION_CODES as $code) {
                $module = explode('.', $code)[0];
                $catalog[$code] ??= ['Eliminar '.$module, $module];
            }
            $ids = [];
            foreach ($catalog as $code => [$name, $module]) {
                $ids[] = Permission::firstOrCreate(['code' => $code], ['name' => $name, 'module' => $module, 'is_active' => true])->id;
            }
            Permission::query()->whereIn('code', [
                'sales.deliveries.update',
                'sales.deliveries.activate',
                'sales.deliveries.block',
                'sales.deliveries.cancel',
                'sales.deliveries.return',
            ])->get()->each(function (Permission $permission): void {
                $permission->roles()->detach();
                $permission->users()->detach();
                $permission->menus()->detach();
                $permission->forceFill(['is_active' => false])->save();
            });
            Permission::query()->whereIn('code', [
                'supplier_payments.view', 'supplier_payments.reconcile',
                'purchase_requisitions.view', 'purchase_requisitions.create', 'purchase_requisitions.update', 'purchase_requisitions.activate', 'purchase_requisitions.block',
                'purchase_quotations.view', 'purchase_quotations.create', 'purchase_quotations.update', 'purchase_quotations.activate', 'purchase_quotations.block',
                'purchase_returns.view', 'purchase_returns.create', 'purchase_returns.update', 'purchase_returns.activate', 'purchase_returns.block',
                'purchase_invoices.view', 'purchase_invoices.create', 'purchase_invoices.update', 'purchase_invoices.activate', 'purchase_invoices.block',
                'purchases.return',
                'purchase_expenses.view', 'purchase_expenses.create', 'purchase_expenses.update', 'purchase_expenses.activate', 'purchase_expenses.block',
            ])->get()->each(function (Permission $permission): void {
                $permission->roles()->detach();
                $permission->users()->detach();
                $permission->menus()->detach();
                $permission->forceFill(['is_active' => false])->save();
            });
            $superAdmin = Role::query()->where('code', 'SUPER_ADMIN')->first();
            if ($superAdmin === null) {
                $superAdmin = Role::query()->create(['code' => 'SUPER_ADMIN', 'name' => 'Super administrador', 'description' => 'Rol global de superadministración.', 'is_system' => true, 'is_active' => true]);
            } elseif (! $superAdmin->is_system) {
                $superAdmin->forceFill(['is_system' => true])->save();
            }
            $superAdmin->permissions()->syncWithoutDetaching($ids);
        }, 3);
    }
}
