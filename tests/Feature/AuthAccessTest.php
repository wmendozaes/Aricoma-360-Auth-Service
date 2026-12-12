<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBranch;
use Database\Seeders\AuthAccessSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('assigns permissions and branch-scoped roles to a user', function (): void {
    $user = User::factory()->create();
    $role = Role::factory()->create();
    $permission = Permission::factory()->create();

    $role->permissions()->attach($permission);
    $user->roles()->attach($role, [
        'scope_type' => 'branch',
        'scope_id' => 42,
    ]);
    $user->permissions()->attach($permission, [
        'scope_type' => 'branch',
        'scope_id' => 42,
        'effect' => 'deny',
    ]);
    UserBranch::factory()->for($user)->create(['branch_id' => 42]);

    $assignedRole = $user->roles()->with('permissions')->firstOrFail();
    $directPermission = $user->permissions()->firstOrFail();

    expect($assignedRole->pivot->scope_type)->toBe('branch')
        ->and($assignedRole->pivot->scope_id)->toBe(42)
        ->and($assignedRole->permissions->modelKeys())->toContain($permission->getKey())
        ->and($directPermission->pivot->effect)->toBe('deny')
        ->and($user->branchAssignments()->value('branch_id'))->toBe(42);
});

it('seeds the super administrator permission catalog idempotently', function (): void {
    $this->seed(AuthAccessSeeder::class);
    $this->seed(AuthAccessSeeder::class);

    $superAdmin = Role::query()
        ->with('permissions')
        ->where('code', 'SUPER_ADMIN')
        ->firstOrFail();

    expect(Role::query()->count())->toBe(1)
        ->and(Permission::query()->count())->toBeGreaterThan(0)
        ->and($superAdmin->is_system)->toBeTrue()
        ->and($superAdmin->permissions->pluck('code'))
        ->toContain(
            'users.create',
            'sales.create',
            'audit.export',
            'users.branches.assign',
            'companies.view',
            'companies.update',
            'branches.view',
            'branches.create',
            'branches.update',
            'branches.activate',
            'branches.deactivate',
            'warehouses.view',
            'warehouses.create',
            'warehouses.update',
            'warehouses.activate',
            'warehouses.deactivate',
            'products.prices.view',
            'products.prices.manage',
            'products.costs.view',
            'products.costs.manage',
            'customers.view',
            'customers.manage',
            'customer_groups.manage',
            'price_lists.assign',
            'price_lists.bulk_update',
            'price_lists.import',
            'price_lists.export',
        );
});
