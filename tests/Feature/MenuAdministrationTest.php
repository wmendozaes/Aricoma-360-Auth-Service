<?php

use App\Models\AuthAuditLog;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\User;
use App\Services\Auth\AccessTokenVerifier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function bindMenuAdministrationClaims(User $actor, array $permissions, array $branchIds = []): void
{
    $claims = (object) [
        'sub' => (string) $actor->getKey(),
        'roles' => [],
        'permissions' => array_map(
            static fn (array $permission): stdClass => (object) $permission,
            $permissions,
        ),
        'branch_ids' => $branchIds,
    ];

    $verifier = Mockery::mock(AccessTokenVerifier::class);
    $verifier->shouldReceive('verify')
        ->with('test-access-token')
        ->andReturn($claims);

    app()->instance(AccessTokenVerifier::class, $verifier);
}

it('returns active menu trees filtered by effective permission scopes', function (): void {
    $actor = User::factory()->create();
    $stockPermission = Permission::factory()->create(['code' => 'inventory.view']);
    $salesPermission = Permission::factory()->create(['code' => 'sales.view']);
    Menu::query()->create([
        'code' => 'dashboard',
        'label' => 'Inicio',
        'route' => '/dashboard',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $inventoryMenu = Menu::query()->create([
        'code' => 'inventory',
        'label' => 'Inventario',
        'route' => '/inventory',
        'sort_order' => 2,
        'is_active' => true,
    ]);
    $inventoryMenu->permissions()->attach($salesPermission);
    $stockMenu = Menu::query()->create([
        'code' => 'stock',
        'label' => 'Existencias',
        'parent_id' => $inventoryMenu->id,
        'route' => '/inventory/stock',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $stockMenu->permissions()->attach($stockPermission);
    $salesMenu = Menu::query()->create([
        'code' => 'sales',
        'label' => 'Ventas',
        'route' => '/sales',
        'sort_order' => 3,
        'is_active' => true,
    ]);
    $salesMenu->permissions()->attach($salesPermission);
    bindMenuAdministrationClaims($actor, [
        ['code' => 'inventory.view', 'scope_type' => 'branch', 'scope_id' => 42],
        ['code' => 'sales.view', 'scope_type' => 'branch', 'scope_id' => 99],
    ], [42]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/menus')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.code', 'dashboard')
        ->assertJsonPath('data.1.code', 'inventory')
        ->assertJsonPath('data.1.route', null)
        ->assertJsonPath('data.1.children.0.code', 'stock')
        ->assertJsonPath('data.1.children.0.route', '/inventory/stock');
});

it('creates menu entries and replaces their permission associations with audit events', function (): void {
    $actor = User::factory()->create();
    $permission = Permission::factory()->create(['code' => 'products.view']);
    bindMenuAdministrationClaims($actor, [
        ['code' => 'menus.manage', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $created = $this->withToken('test-access-token')
        ->postJson('/api/v1/admin/menus', [
            'code' => 'products',
            'label' => 'Productos',
            'route' => '/products',
            'icon' => 'box',
            'sort_order' => 10,
            'is_active' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'products');
    $menuId = $created->json('data.id');

    bindMenuAdministrationClaims($actor, [
        ['code' => 'permissions.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);
    $this->withToken('test-access-token')
        ->putJson('/api/v1/admin/menus/'.$menuId.'/permissions', [
            'permission_ids' => [$permission->id],
        ])
        ->assertOk()
        ->assertJsonPath('data.permission_ids.0', $permission->id);

    $this->assertDatabaseHas('menu_permissions', [
        'menu_id' => $menuId,
        'permission_id' => $permission->id,
    ]);
    $this->assertDatabaseCount('auth_audit_logs', 2);
    $auditEvents = AuthAuditLog::query()->orderBy('id')->get();
    expect($auditEvents->first()->action)->toBe('menu.create')
        ->and($auditEvents->last()->action)->toBe('menu.permissions.replace');

    bindMenuAdministrationClaims($actor, [
        ['code' => 'menus.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);
    $this->withToken('test-access-token')
        ->getJson('/api/v1/admin/menus')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.permissions.0.code', 'products.view');
});

it('rejects menu hierarchy cycles without changing or auditing the menu', function (): void {
    $actor = User::factory()->create();
    $parent = Menu::query()->create([
        'code' => 'catalog',
        'label' => 'Catálogo',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $child = Menu::query()->create([
        'code' => 'products',
        'label' => 'Productos',
        'parent_id' => $parent->id,
        'route' => '/products',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    bindMenuAdministrationClaims($actor, [
        ['code' => 'menus.manage', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/admin/menus/'.$parent->id, [
            'code' => 'catalog',
            'label' => 'Catálogo',
            'parent_id' => $child->id,
            'route' => null,
            'icon' => null,
            'sort_order' => 1,
            'is_active' => true,
        ])
        ->assertStatus(409);

    expect($parent->fresh()->parent_id)->toBeNull()
        ->and(AuthAuditLog::query()->count())->toBe(0);
});
