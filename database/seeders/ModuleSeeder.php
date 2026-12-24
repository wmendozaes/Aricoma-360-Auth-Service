<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuleSeeder extends Seeder
{
    /**
     * These modules are the root nodes of the existing menu tree. The Auth
     * schema stores modules and menu items in the same hierarchical table.
     */
    public const MODULES = [
        'products' => ['Productos', 'pi pi-box', 20],
        'cash' => ['Operaciones de caja', 'pi pi-wallet', 30],
        'sales' => ['Ventas', 'pi pi-shopping-cart', 32],
        'order_management' => ['Pedidos', 'pi pi-shopping-bag', 34],
        'customer_management' => ['Directorio', 'pi pi-users', 36],
        'accounts' => ['Cuentas', 'pi pi-wallet', 38],
        'inventory' => ['Inventario', 'pi pi-warehouse', 40],
        'purchases' => ['Compras', 'pi pi-shopping-cart', 50],
        'administration' => ['Administración', 'pi pi-cog', 60],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::MODULES as $code => [$label, $icon, $sortOrder]) {
                $module = $this->updateDefaultMenu($code, [
                    'label' => $label,
                    'parent_id' => null,
                    'route' => null,
                    'icon' => $icon,
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                ]);
                $module->forceFill([
                    'label' => $label,
                    'parent_id' => null,
                    'route' => null,
                    'icon' => $icon,
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                ])->save();
                if (in_array($code, ['cash', 'sales', 'order_management', 'customer_management'], true)) {
                    $module->permissions()->sync([]);
                }
            }

            Menu::query()->where('code', 'dashboard')->update(['is_active' => false]);
        }, 3);
    }

    /** @param array<string, mixed> $defaults */
    public static function updateDefaultMenu(string $code, array $defaults): Menu
    {
        $existing = Menu::query()->where('code', $code)->first();

        // Keep editable values for existing menu records; the seeder only
        // supplies defaults when creating a menu for the first time.
        return Menu::query()->updateOrCreate(
            ['code' => $code],
            $existing ? $existing->only(array_keys($defaults)) : $defaults,
        );
    }
}
