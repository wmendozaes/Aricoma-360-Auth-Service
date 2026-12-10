<?php

use App\Models\AuthAuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AccessTokenVerifier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function bindRoleAdministrationClaims(User $actor, array $permissions): void
{
    $claims = (object) [
        'sub' => (string) $actor->getKey(),
        'roles' => [],
        'permissions' => array_map(
            static fn (array $permission): stdClass => (object) $permission,
            $permissions,
        ),
        'branch_ids' => [],
    ];

    $verifier = Mockery::mock(AccessTokenVerifier::class);
    $verifier->shouldReceive('verify')
        ->with('test-access-token')
        ->andReturn($claims);

    app()->instance(AccessTokenVerifier::class, $verifier);
}

it('lists roles and their active permissions for users with the global roles.view grant', function (): void {
    $actor = User::factory()->create();
    $role = Role::factory()->create(['code' => 'CASHIER']);
    $permission = Permission::factory()->create(['code' => 'sales.create']);
    $role->permissions()->attach($permission);
    bindRoleAdministrationClaims($actor, [
        ['code' => 'roles.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/roles')
        ->assertOk()
        ->assertJsonPath('data.0.id', $role->id)
        ->assertJsonPath('data.0.permissions.0.code', 'sales.create');
});

it('creates and audits a non-system role', function (): void {
    $actor = User::factory()->create();
    bindRoleAdministrationClaims($actor, [
        ['code' => 'roles.create', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->postJson('/api/v1/roles', [
            'code' => 'STORE_MANAGER',
            'name' => 'Store manager',
            'description' => 'Manages a store.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'STORE_MANAGER')
        ->assertJsonPath('data.is_system', false);

    $role = Role::query()->where('code', 'STORE_MANAGER')->firstOrFail();
    $audit = AuthAuditLog::query()->firstOrFail();
    expect($audit->actor_user_id)->toBe($actor->id)
        ->and($audit->subject_user_id)->toBeNull()
        ->and($audit->subject_type)->toBe('role')
        ->and($audit->subject_id)->toBe((string) $role->id)
        ->and($audit->action)->toBe('role.create');
});

it('replaces active role permissions atomically and audits the change', function (): void {
    $actor = User::factory()->create();
    $role = Role::factory()->create(['code' => 'INVENTORY']);
    $oldPermission = Permission::factory()->create(['code' => 'inventory.view']);
    $newPermission = Permission::factory()->create(['code' => 'inventory.adjust']);
    $role->permissions()->attach($oldPermission);
    bindRoleAdministrationClaims($actor, [
        ['code' => 'permissions.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/roles/'.$role->id.'/permissions', [
            'permission_ids' => [$newPermission->id],
        ])
        ->assertOk()
        ->assertJsonPath('data.role_id', $role->id)
        ->assertJsonPath('data.permission_ids', [$newPermission->id]);

    expect($role->fresh()->permissions->modelKeys())->toBe([$newPermission->id]);

    $audit = AuthAuditLog::query()->firstOrFail();
    expect($audit->subject_type)->toBe('role')
        ->and($audit->subject_id)->toBe((string) $role->id)
        ->and($audit->action)->toBe('role.permissions.replace')
        ->and($audit->old_values)->toBe(['permission_ids' => [$oldPermission->id]])
        ->and($audit->new_values)->toBe(['permission_ids' => [$newPermission->id]]);
});

it('rejects invalid permission assignments and protects system roles', function (): void {
    $actor = User::factory()->create();
    $role = Role::factory()->create();
    $systemRole = Role::factory()->create([
        'code' => 'SUPER_ADMIN',
        'is_system' => true,
    ]);
    bindRoleAdministrationClaims($actor, [
        ['code' => 'permissions.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/roles/'.$role->id.'/permissions', ['permission_ids' => [999999]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['permission_ids.0']);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/roles/'.$systemRole->id.'/permissions', ['permission_ids' => []])
        ->assertStatus(409);

    $this->assertDatabaseCount('auth_audit_logs', 0);
});
