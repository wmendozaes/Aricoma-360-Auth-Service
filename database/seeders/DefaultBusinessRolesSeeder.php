<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DefaultBusinessRolesSeeder extends Seeder
{
    public const ROLES = [
        'cajero' => 'Cajero',
        'supervisor_caja' => 'Supervisor caja',
        'almacenero' => 'Almacenero',
        'supervisor_almacen' => 'Supervisor almacén',
        'encargado_compras' => 'Encargado compras',
        'supervisor_ventas' => 'Supervisor ventas',
        'encargado_cobranzas' => 'Encargado cobranzas',
        'contador' => 'Contador',
        'gerente_sucursal' => 'Gerente sucursal',
        'auditor' => 'Auditor',
        'administrador' => 'Administrador',
        'super_admin' => 'Super administrador',
    ];

    public const DELETE_PERMISSION_CODES = ['users.delete', 'roles.delete', 'permissions.delete', 'branches.delete', 'warehouses.delete', 'products.delete', 'price_lists.delete', 'inventory.delete', 'cash.delete', 'sales.delete', 'purchases.delete', 'customers.delete', 'suppliers.delete'];

    public const MATRIX = [
        'cajero' => ['cash.open', 'cash.close', 'sales.view', 'sales.create', 'sales.invoices.view', 'sales.invoices.issue', 'sales.quotes.view', 'sales.quotes.create', 'sales.quotes.update', 'sales.quotes.return', 'sales.quotes.cancel', 'sales.orders.view', 'sales.orders.create', 'sales.orders.update', 'sales.orders.return', 'sales.orders.cancel', 'products.view', 'customers.view', 'currencies.view', 'inventory.view', 'price_lists.view'],
        'supervisor_caja' => ['cash.open', 'cash.close.any', 'cash.view.all', 'cash.reconcile', 'cash.authorize_reconcile', 'cash.registers.view', 'cash.registers.create', 'cash.registers.update', 'cash.registers.activate', 'cash.registers.deactivate', 'sales.view', 'sales.invoices.view', 'sales.invoices.issue', 'sales.approve', 'sales.cancel', 'sales.authorize_cancel', 'sales.quotes.view', 'sales.quotes.create', 'sales.quotes.update', 'sales.quotes.return', 'sales.quotes.cancel', 'sales.orders.view', 'sales.orders.create', 'sales.orders.update', 'sales.orders.return', 'sales.orders.cancel', 'products.view', 'customers.view', 'currencies.view', 'price_lists.view'],
        'almacenero' => ['branches.view', 'inventory.view', 'inventory.transfer', 'inventory.transfer.request', 'inventory.transfer.update', 'inventory.transfer.send', 'inventory.transfer.confirm', 'inventory.transfer.reject', 'products.view', 'warehouses.view', 'sales.deliveries.view', 'sales.deliveries.create'],
        'supervisor_almacen' => ['branches.view', 'inventory.view', 'inventory.transfer', 'inventory.transfer.request', 'inventory.transfer.update', 'inventory.transfer.send', 'inventory.transfer.confirm', 'inventory.transfer.reject', 'inventory.approve', 'inventory.adjust', 'inventory.authorize_adjustment', 'products.view', 'warehouses.view', 'sales.deliveries.view', 'sales.deliveries.create'],
        'encargado_compras' => ['suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.activate', 'suppliers.deactivate', 'purchases.view', 'purchases.create', 'purchases.update', 'purchases.approve', 'purchases.cancel', 'purchases.pay', 'purchases.return', 'inventory.view', 'products.view'],
        'supervisor_ventas' => ['sales.view', 'sales.create', 'sales.quotes.view', 'sales.quotes.create', 'sales.quotes.update', 'sales.quotes.return', 'sales.quotes.cancel', 'sales.orders.view', 'sales.orders.create', 'sales.orders.update', 'sales.orders.return', 'sales.orders.cancel', 'sales.deliveries.view', 'sales.deliveries.create', 'sales.approve', 'sales.cancel', 'sales.return', 'sales.discount', 'sales.authorize_discount', 'sales.authorize_cancel', 'sales.credit.limit', 'customers.view', 'products.view', 'currencies.view', 'price_lists.view', 'reports.view'],
        'encargado_cobranzas' => ['sales.view', 'sales.create', 'sales.quotes.view', 'sales.quotes.create', 'sales.quotes.update', 'sales.quotes.return', 'sales.quotes.cancel', 'sales.orders.view', 'sales.orders.create', 'sales.orders.update', 'sales.orders.return', 'sales.orders.cancel', 'sales.approve', 'customers.view', 'products.view', 'currencies.view', 'price_lists.view'],
        'contador' => ['sales.view', 'cash.view.all', 'purchases.view', 'reports.view', 'audit.view', 'currencies.view', 'exchange_rates.view'],
        'gerente_sucursal' => ['sales.view', 'sales.create', 'sales.quotes.view', 'sales.quotes.create', 'sales.quotes.update', 'sales.quotes.return', 'sales.quotes.cancel', 'sales.orders.view', 'sales.orders.create', 'sales.orders.update', 'sales.orders.return', 'sales.orders.cancel', 'sales.deliveries.view', 'sales.deliveries.create', 'sales.approve', 'sales.cancel', 'sales.return', 'sales.discount', 'sales.authorize_discount', 'sales.authorize_cancel', 'sales.credit.limit', 'cash.open', 'cash.close', 'cash.close.any', 'cash.view.all', 'cash.reconcile', 'cash.authorize_reconcile', 'cash.registers.view', 'cash.registers.create', 'cash.registers.update', 'cash.registers.activate', 'cash.registers.deactivate', 'inventory.view', 'inventory.transfer', 'inventory.transfer.request', 'inventory.transfer.update', 'inventory.transfer.send', 'inventory.transfer.confirm', 'inventory.transfer.reject', 'inventory.approve', 'inventory.adjust', 'inventory.authorize_adjustment', 'purchases.view', 'purchases.create', 'purchases.update', 'purchases.approve', 'purchases.cancel', 'purchases.pay', 'purchases.return', 'suppliers.view', 'customers.view', 'products.view', 'currencies.view', 'reports.view', 'users.view', 'branches.view', 'warehouses.view'],
        'auditor' => ['companies.view', 'branches.view', 'warehouses.view', 'sales.view', 'sales.quotes.view', 'sales.orders.view', 'sales.deliveries.view', 'cash.view.all', 'purchases.view', 'suppliers.view', 'inventory.view', 'products.view', 'products.prices.view', 'products.costs.view', 'customers.view', 'reports.view', 'audit.view', 'currencies.view', 'exchange_rates.view'],
        'administrador' => ['users.view', 'users.create', 'users.update', 'users.password.reset', 'users.activate', 'users.deactivate', 'users.branches.assign', 'roles.view', 'roles.create', 'roles.update', 'roles.activate', 'roles.deactivate', 'roles.assign', 'permissions.view', 'permissions.assign', 'companies.view', 'companies.update', 'branches.view', 'branches.create', 'branches.update', 'branches.activate', 'branches.deactivate', 'warehouses.view', 'warehouses.create', 'warehouses.update', 'warehouses.activate', 'warehouses.deactivate', 'products.view', 'products.create', 'products.update', 'products.activate', 'products.deactivate', 'product_categories.view', 'product_categories.create', 'product_categories.update', 'product_categories.activate', 'product_categories.deactivate', 'product_brands.view', 'product_brands.create', 'product_brands.update', 'product_brands.activate', 'product_brands.deactivate', 'units_of_measure.view', 'units_of_measure.create', 'units_of_measure.update', 'units_of_measure.activate', 'units_of_measure.deactivate', 'products.prices.view', 'products.prices.manage', 'products.prices.create', 'products.prices.update', 'products.prices.activate', 'products.prices.deactivate', 'products.costs.view', 'currencies.view', 'customers.view', 'customers.create', 'customers.update', 'customers.activate', 'customers.deactivate', 'customers.manage', 'customer_groups.view', 'customer_groups.create', 'customer_groups.update', 'customer_groups.activate', 'customer_groups.deactivate', 'customer_groups.manage', 'price_lists.view', 'price_lists.create', 'price_lists.update', 'price_lists.activate', 'price_lists.deactivate', 'price_lists.assign', 'sales.view', 'sales.create', 'sales.approve', 'sales.cancel', 'sales.return', 'cash.open', 'cash.close.any', 'cash.view.all', 'cash.reconcile', 'cash.authorize_reconcile', 'cash.registers.view', 'cash.registers.create', 'cash.registers.update', 'cash.registers.activate', 'cash.registers.deactivate', 'inventory.view', 'inventory.transfer', 'inventory.approve', 'inventory.adjust', 'purchases.view', 'purchases.create', 'purchases.update', 'purchases.approve', 'purchases.cancel', 'purchases.pay', 'purchases.return', 'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.activate', 'suppliers.deactivate', 'reports.view', 'audit.view', 'menus.view', 'menus.manage', 'parameters.view', 'parameters.manage'],
        'super_admin' => ['*'],
    ];

    public const EXTRA_PERMISSIONS = [
        'roles.super_admin.assign' => ['Asignar super administrador', 'roles'],
        'roles.super_admin.manage' => ['Modificar super administrador', 'roles'],
        'permissions.create' => ['Crear permisos', 'permissions'],
        'permissions.update' => ['Actualizar permisos', 'permissions'],
        'permissions.delete' => ['Desactivar permisos', 'permissions'],
        'sales.authorize_discount' => ['Autorizar descuentos excepcionales', 'sales'],
        'sales.authorize_cancel' => ['Autorizar anulaciones excepcionales', 'sales'],
        'sales.credit.limit' => ['Administrar límites de crédito', 'sales'],
        'cash.authorize_reconcile' => ['Autorizar diferencias de caja', 'cash'],
        'inventory.authorize_adjustment' => ['Autorizar ajustes excepcionales', 'inventory'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $catalog = AuthAccessSeeder::permissionCatalog();
            foreach (self::EXTRA_PERMISSIONS as $code => $definition) {
                $catalog[$code] ??= $definition;
            }
            $permissions = [];
            foreach ($catalog as $code => [$name, $module]) {
                $permission = Permission::firstOrCreate(['code' => $code], ['name' => $name, 'module' => $module, 'is_active' => true]);
                if ($permission->is_active) {
                    $permissions[$code] = $permission->id;
                }
            }
            foreach (self::DELETE_PERMISSION_CODES as $code) {
                $module = explode('.', $code)[0];
                $permission = Permission::firstOrCreate(['code' => $code], ['name' => 'Eliminar '.str_replace('_', ' ', $module), 'module' => $module, 'is_active' => true]);
                if ($permission->is_active) {
                    $permissions[$code] = $permission->id;
                }
            }
            foreach (self::ROLES as $code => $name) {
                $role = Role::query()->where('code', $code)->lockForUpdate()->first();
                if (! $role) {
                    $role = Role::query()->create([
                        'code' => $code,
                        'name' => $name,
                        'description' => "Perfil predeterminado configurable: $name.",
                        'is_system' => $code === 'super_admin',
                        'is_active' => true,
                    ]);
                } elseif ($code === 'super_admin' && ! $role->is_system) {
                    $role->forceFill(['is_system' => true])->save();
                }
                $permissionCodes = self::MATRIX[$code];
                if (in_array($code, ['supervisor_ventas', 'encargado_cobranzas', 'gerente_sucursal', 'administrador'], true)) {
                    array_push($permissionCodes, 'receivables.view', 'receivables.create', 'receivables.update', 'receivables.activate', 'receivables.block', 'receivables.pay');
                }
                if (in_array($code, ['gerente_sucursal', 'administrador'], true)) {
                    array_push($permissionCodes, 'inventory.transfer.request', 'inventory.transfer.update', 'inventory.transfer.send', 'inventory.transfer.confirm', 'inventory.transfer.reject');
                }
                if (in_array($code, ['cajero', 'supervisor_caja', 'supervisor_ventas', 'gerente_sucursal', 'administrador'], true)) {
                    array_push($permissionCodes, 'sales.invoices.view', 'sales.invoices.issue');
                }
                if (in_array($code, ['encargado_compras', 'gerente_sucursal', 'administrador'], true)) {
                    array_push($permissionCodes, 'payables.view', 'payables.create', 'payables.update', 'payables.activate', 'payables.block', 'payables.pay', 'supplier_payments.view', 'supplier_payments.reconcile');
                    array_push($permissionCodes, 'purchase_requisitions.view', 'purchase_requisitions.create', 'purchase_requisitions.update', 'purchase_requisitions.activate', 'purchase_requisitions.block', 'purchase_quotations.view', 'purchase_quotations.create', 'purchase_quotations.update', 'purchase_quotations.activate', 'purchase_quotations.block');
                    array_push($permissionCodes, 'purchase_receipts.view', 'purchase_receipts.create', 'purchase_receipts.update', 'purchase_receipts.activate', 'purchase_receipts.block');
                    array_push($permissionCodes, 'purchase_returns.view', 'purchase_returns.create', 'purchase_returns.update', 'purchase_returns.activate', 'purchase_returns.block');
                    array_push($permissionCodes, 'purchase_invoices.view', 'purchase_invoices.create', 'purchase_invoices.update', 'purchase_invoices.activate', 'purchase_invoices.block');
                    array_push($permissionCodes, 'purchase_expenses.view', 'purchase_expenses.create', 'purchase_expenses.update', 'purchase_expenses.activate', 'purchase_expenses.block');
                }
                if ($code === 'encargado_compras') {
                    $permissionCodes[] = 'currencies.view';
                }
                if (in_array($code, ['contador', 'auditor'], true)) {
                    $permissionCodes[] = 'payables.view';
                    $permissionCodes[] = 'supplier_payments.view';
                    if ($code === 'contador') $permissionCodes[] = 'supplier_payments.reconcile';
                }
                if (in_array($code, ['contador', 'auditor'], true)) {
                    array_push($permissionCodes, 'purchase_requisitions.view', 'purchase_quotations.view');
                    $permissionCodes[] = 'purchase_receipts.view';
                    $permissionCodes[] = 'purchase_returns.view';
                    $permissionCodes[] = 'purchase_invoices.view';
                    $permissionCodes[] = 'purchase_expenses.view';
                }
                if (in_array($code, ['contador', 'auditor'], true)) {
                    $permissionCodes[] = 'receivables.view';
                }
                if (in_array($code, ['contador', 'auditor'], true)) {
                    $permissionCodes[] = 'sales.invoices.view';
                }
                if (in_array($code, ['cajero', 'supervisor_caja', 'supervisor_ventas', 'gerente_sucursal', 'administrador'], true)) {
                    array_push($permissionCodes, 'sales.returns.view', 'sales.returns.create', 'sales.returns.update', 'sales.returns.activate', 'sales.returns.block', 'sales.return');
                }
                if ($code === 'auditor') {
                    $permissionCodes[] = 'sales.returns.view';
                }
                if ($code === 'administrador') {
                    array_push($permissionCodes, 'sales.quotes.view', 'sales.quotes.create', 'sales.quotes.update', 'sales.quotes.return', 'sales.quotes.cancel');
                    array_push($permissionCodes, 'sales.orders.view', 'sales.orders.create', 'sales.orders.update', 'sales.orders.return', 'sales.orders.cancel');
                    array_push($permissionCodes, 'sales.deliveries.view', 'sales.deliveries.create');
                }
                if (in_array('products.view', $permissionCodes, true) && isset($permissions['product_categories.view'])) {
                    $permissionCodes[] = 'product_categories.view';
                }
                $ids = $code === 'super_admin' ? array_values($permissions) : array_values(array_intersect_key($permissions, array_flip($permissionCodes)));
                if ($code === 'auditor') {
                    $ids = array_values(array_filter($ids, fn ($id) => self::isReadOnly(Permission::query()->findOrFail($id)->code)));
                    $role->permissions()->sync($ids);
                } else {
                    $role->permissions()->syncWithoutDetaching($ids);
                }
                if ($code !== 'super_admin') {
                    foreach (['discount', 'cancel_sale', 'inventory_adjustment', 'cash_difference'] as $action) {
                        DB::table('role_authorization_limits')->insertOrIgnore([
                            'role_id' => $role->getKey(),
                            'branch_id' => 0,
                            'action' => $action,
                            'maximum_percent' => null,
                            'maximum_amount' => null,
                            'maximum_quantity' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }, 3);
    }

    private static function isReadOnly(string $code): bool
    {
        $action = substr($code, strrpos($code, '.') + 1);

        return in_array($action, ['view', 'read', 'list', 'show', 'index', 'export'], true)
            || in_array($code, ['customers.view', 'products.prices.view', 'products.costs.view'], true);
    }
}

