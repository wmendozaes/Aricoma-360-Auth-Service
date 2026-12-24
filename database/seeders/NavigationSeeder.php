<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NavigationSeeder extends Seeder
{
    /** @var array<string, array{string|null, string, string, string, int, list<string>}> */
    public const ITEMS = [
        'dashboard.overview' => [null, 'Dashboard', '/', 'pi pi-home', 10, []],
        'products.catalog' => ['products', 'Catálogo', '/products/catalog', 'pi pi-box', 10, ['products.view']],
        'products.price_lists' => ['products', 'Listas de precios', '/products/price-lists', 'pi pi-tags', 20, ['price_lists.view']],
        'products.prices' => ['products', 'Precios', '/products/prices', 'pi pi-dollar', 30, ['products.prices.view']],
        'products.categories' => ['products', 'Categorías', '/products/categories', 'pi pi-sitemap', 40, ['product_categories.view']],
        'products.brands' => ['products', 'Marcas', '/products/brands', 'pi pi-bookmark', 50, ['product_brands.view']],
        'products.units' => ['products', 'Unidades de medida', '/products/units', 'pi pi-sliders-h', 60, ['units_of_measure.view']],
        'sales.cash' => ['cash', 'Apertura/Cierre', '/cash/open-close', 'pi pi-wallet', 10, ['cash.open', 'cash.view.all', 'cash.close']],
        'sales.cash_registers' => ['cash', 'Cajas', '/cash/registers', 'pi pi-desktop', 20, ['cash.registers.view']],
        'sales.pos' => ['sales', 'Nueva Venta', '/sales/new', 'pi pi-shopping-cart', 10, ['sales.create']],
        'sales.history' => ['sales', 'Historial', '/sales/history', 'pi pi-history', 20, ['sales.view']],
        'sales.quotes' => ['sales', 'Cotizaciones', '/sales/quotes', 'pi pi-file', 30, ['sales.quotes.view']],
        'sales.receivables' => ['accounts', 'Cuentas por cobrar', '/sales/receivables', 'pi pi-credit-card', 20, ['receivables.view']],
        'sales.invoices' => ['sales', 'Facturas', '/sales/invoices', 'pi pi-file', 50, ['sales.invoices.view']],
        'sales.returns' => ['sales', 'Devoluciones', '/sales/returns', 'pi pi-replay', 60, ['sales.returns.view']],
        'sales.orders' => ['order_management', 'Ordenes de venta', '/sales/orders', 'pi pi-shopping-bag', 10, ['sales.orders.view']],
        'sales.deliveries' => ['order_management', 'Despachos y entregas', '/sales/deliveries', 'pi pi-truck', 20, ['sales.deliveries.view']],
        'sales.customers' => ['customer_management', 'Clientes', '/sales/customers', 'pi pi-users', 10, ['customers.view']],
        'sales.customer_groups' => ['customer_management', 'Grupos', '/sales/customer-groups', 'pi pi-users', 20, ['customer_groups.view']],
        'inventory.stock' => ['inventory', 'Existencias', '/inventory', 'pi pi-warehouse', 10, ['inventory.view']],
        'inventory.movements' => ['inventory', 'Kardex', '/inventory/kardex', 'pi pi-list', 20, ['inventory.view']],
        'inventory.transfers' => ['inventory', 'Transferencias entre almacenes', '/inventory/transfers', 'pi pi-sync', 30, ['inventory.transfer']],
        'inventory.counts' => ['inventory', 'Conteo fisico', '/inventory/counts', 'pi pi-clipboard', 40, ['inventory.adjust']],
        'purchases.purchases' => ['purchases', 'Ordenes de compra', '/purchases/orders', 'pi pi-shopping-cart', 10, ['purchases.view']],
        'purchases.receipts' => ['purchases', 'Recepciones de compra', '/purchases/receipts', 'pi pi-inbox', 20, ['purchase_receipts.view']],
        'purchases.returns' => ['purchases', 'Devoluciones a proveedores', '/purchases/returns', 'pi pi-replay', 30, ['purchase_returns.view']],
        'purchases.invoices' => ['purchases', 'Facturas de compra', '/purchases/invoices', 'pi pi-file', 35, ['purchase_invoices.view']],
        'purchases.expenses' => ['purchases', 'Gastos de compra', '/purchases/expenses', 'pi pi-wallet', 38, ['purchase_expenses.view']],
        'purchases.suppliers' => ['purchases', 'Proveedores', '/purchases/suppliers', 'pi pi-truck', 40, ['suppliers.view']],
        'purchases.payables' => ['accounts', 'Cuentas por pagar', '/purchases/payables', 'pi pi-wallet', 10, ['payables.view']],
        'purchases.payment_reconciliation' => ['purchases', 'Conciliacion de pagos', '/purchases/payment-reconciliation', 'pi pi-check-circle', 55, ['supplier_payments.view']],
        'purchases.requisitions' => ['purchases', 'Requisiciones de compra', '/purchases/requisitions', 'pi pi-file-edit', 60, ['purchase_requisitions.view']],
        'purchases.quotations' => ['purchases', 'Cotizaciones de compra', '/purchases/quotations', 'pi pi-file', 70, ['purchase_quotations.view']],
        'administration.users' => ['administration', 'Usuarios', '/administration/users', 'pi pi-users', 10, ['users.view']],
        'administration.roles' => ['administration', 'Roles', '/administration/roles', 'pi pi-id-card', 20, ['roles.view']],
        'administration.permissions' => ['administration', 'Permisos', '/administration/permissions', 'pi pi-key', 30, ['permissions.view']],
        'administration.menus' => ['administration', 'Menús', '/administration/menus', 'pi pi-bars', 40, ['menus.view']],
        'administration.branches' => ['administration', 'Sucursales', '/admin/branches', 'pi pi-building', 50, ['branches.view']],
        'administration.warehouses' => ['administration', 'Almacenes', '/admin/warehouses', 'pi pi-warehouse', 60, ['warehouses.view']],
        'administration.parameters' => ['administration', 'Parámetros del sistema', '/admin/parameters', 'pi pi-sliders-h', 70, ['parameters.view']],
        'administration.audit' => ['administration', 'Auditoría', '/admin/audit', 'pi pi-history', 80, ['audit.view']],
    ];

    private const PREVIOUS_ROUTES = [
        'purchases.purchases' => '/purchases',
        'products.catalog' => '/products',
        'administration.users' => '/admin/users',
        'administration.roles' => '/admin/roles',
        'administration.permissions' => '/admin/permissions',
        'administration.menus' => '/admin/menus',
    ];

    private const RESTRUCTURED_ITEMS = [
        'sales.cash', 'sales.cash_registers', 'sales.pos', 'sales.history', 'sales.quotes',
        'sales.receivables', 'sales.invoices', 'sales.returns', 'sales.orders',
        'sales.deliveries', 'sales.customers', 'sales.customer_groups', 'purchases.payables',
        'inventory.counts',
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::ITEMS as $code => [$moduleCode, $label, $route, $icon, $sortOrder, $permissionCodes]) {
                $parent = $moduleCode === null
                    ? null
                    : Menu::query()->where('code', $moduleCode)->firstOrFail();
                $existing = Menu::query()->where('code', $code)->first();
                $menu = ModuleSeeder::updateDefaultMenu($code, [
                    'label' => $label,
                    'parent_id' => $parent?->getKey(),
                    'route' => $route,
                    'icon' => $icon,
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                ]);

                if ($existing !== null && (int) $menu->parent_id !== (int) $parent?->getKey()) {
                    $menu->forceFill(['parent_id' => $parent?->getKey()])->save();
                }

                if ($code === 'dashboard.overview') {
                    $menu->fill([
                        'label' => $label,
                        'parent_id' => null,
                        'route' => $route,
                        'icon' => $icon,
                        'sort_order' => $sortOrder,
                        'is_active' => true,
                    ]);
                    $menu->save();
                }

                // Migrate the old seeded paths while leaving custom routes intact.
                if ($existing !== null && ($existing->route ?? null) === (self::PREVIOUS_ROUTES[$code] ?? null)) {
                    $menu->route = $route;
                    $menu->save();
                }

                if (in_array($code, self::RESTRUCTURED_ITEMS, true)) {
                    $menu->forceFill([
                        'label' => $label,
                        'route' => $route,
                        'icon' => $icon,
                        'sort_order' => $sortOrder,
                        'is_active' => true,
                    ])->save();
                }

                // Existing menu permission assignments may be intentional
                // customizations, so other defaults are attached only when a
                // menu is first created. Purchase planning entries are synced
                // on every run because earlier versions may have created them
                // without their required view permission.
                if (in_array($code, [...self::RESTRUCTURED_ITEMS, 'purchases.receipts', 'purchases.returns', 'purchases.requisitions', 'purchases.quotations', 'purchases.payment_reconciliation', 'inventory.transfers'], true)) {
                    $permissions = Permission::query()
                        ->whereIn('code', $permissionCodes)
                        ->get(['id', 'code']);
                    if ($permissions->count() !== count(array_unique($permissionCodes))) {
                        throw new RuntimeException("A default navigation permission is missing for menu [$code].");
                    }
                    $menu->permissions()->sync($permissions->modelKeys());
                } elseif ($existing === null && $permissionCodes !== []) {
                    $permissions = Permission::query()
                        ->whereIn('code', $permissionCodes)
                        ->get(['id', 'code']);
                    if ($permissions->count() !== count(array_unique($permissionCodes))) {
                        throw new RuntimeException("A default navigation permission is missing for menu [$code].");
                    }
                    $menu->permissions()->syncWithoutDetaching($permissions->modelKeys());
                }

                if ($code === 'products.brands' && $existing !== null) {
                    $legacyPermission = Permission::query()->where('code', 'products.view')->first();
                    $brandViewPermission = Permission::query()->where('code', 'product_brands.view')->first();

                    if ($legacyPermission !== null
                        && $brandViewPermission !== null
                        && $menu->permissions()->count() === 1
                        && $menu->permissions()->whereKey($legacyPermission->getKey())->exists()) {
                        $menu->permissions()->sync([$brandViewPermission->getKey()]);
                    }
                }

                if ($code === 'products.categories' && $existing !== null) {
                    $legacyPermission = Permission::query()->where('code', 'products.view')->first();
                    $categoryViewPermission = Permission::query()->where('code', 'product_categories.view')->first();

                    if ($legacyPermission !== null
                        && $categoryViewPermission !== null
                        && $menu->permissions()->count() === 1
                        && $menu->permissions()->whereKey($legacyPermission->getKey())->exists()) {
                        $menu->permissions()->sync([$categoryViewPermission->getKey()]);
                    }
                }

                if ($code === 'products.units' && $existing !== null) {
                    $legacyPermission = Permission::query()->where('code', 'products.view')->first();
                    $unitViewPermission = Permission::query()->where('code', 'units_of_measure.view')->first();

                    if ($legacyPermission !== null
                        && $unitViewPermission !== null
                        && $menu->permissions()->count() === 1
                        && $menu->permissions()->whereKey($legacyPermission->getKey())->exists()) {
                        $menu->permissions()->sync([$unitViewPermission->getKey()]);
                    }
                }
            }
        }, 3);
    }
}
