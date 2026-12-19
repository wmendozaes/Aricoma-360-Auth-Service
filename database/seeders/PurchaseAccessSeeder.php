<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PurchaseAccessSeeder extends Seeder
{
    public const PERMISSIONS = [
        'suppliers.view' => ['Consultar proveedores', 'purchases'],
        'suppliers.create' => ['Crear proveedores', 'purchases'],
        'suppliers.update' => ['Actualizar proveedores', 'purchases'],
        'purchases.view' => ['Consultar compras y saldos de proveedores', 'purchases'],
        'purchases.pay' => ['Registrar pagos a proveedores', 'purchases'],
        'purchases.return' => ['Registrar devoluciones a proveedores', 'purchases'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $role = Role::query()->where('code', 'super_admin')->where('is_system', true)->lockForUpdate()->firstOrFail();
            $ids = [];
            foreach (self::PERMISSIONS as $code => [$name,$module]) {
                $permission = Permission::firstOrCreate(['code' => $code], ['name' => $name, 'module' => $module, 'is_active' => true]);
                if ($permission->is_active) {
                    $ids[] = $permission->id;
                }
            }
            $role->permissions()->syncWithoutDetaching($ids);
            $menu = Menu::query()->where('code', 'purchases.purchases')->first();
            if ($menu && $menu->permissions()->exists()) {
                $menu->permissions()->syncWithoutDetaching($ids);
            }
        });
    }
}
