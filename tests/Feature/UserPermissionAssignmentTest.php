<?php

use App\Models\AuthAuditLog;
use App\Models\Permission;
use App\Models\User;
use App\Services\Auth\AccessTokenVerifier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function bindUserPermissionAssignmentClaims(User $actor, array $permissions): void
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

it('lists active permission catalog entries only for users with global permission-view access', function (): void {
    $actor = User::factory()->create();
    $permission = Permission::factory()->create([
        'code' => 'inventory.view',
        'name' => 'Ver inventario',
        'module' => 'inventory',
    ]);
    Permission::factory()->create(['code' => 'disabled.permission', 'is_active' => false]);
    bindUserPermissionAssignmentClaims($actor, [
        ['code' => 'permissions.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/permissions')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $permission->id)
        ->assertJsonPath('data.0.code', 'inventory.view')
        ->assertJsonPath('data.0.module', 'inventory');
});

it('replaces user permission effects by scope and audits only effective changes', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    $globalPermission = Permission::factory()->create(['code' => 'inventory.view']);
    $branchPermission = Permission::factory()->create(['code' => 'sales.create']);
    $subject->permissions()->attach($globalPermission, [
        'scope_type' => 'global',
        'scope_id' => 0,
        'effect' => 'deny',
    ]);
    bindUserPermissionAssignmentClaims($actor, [
        ['code' => 'permissions.view', 'scope_type' => 'global', 'scope_id' => null],
        ['code' => 'permissions.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $payload = [
        'assignments' => [
            [
                'permission_id' => $globalPermission->id,
                'scope_type' => 'global',
                'effect' => 'allow',
            ],
            [
                'permission_id' => $branchPermission->id,
                'scope_type' => 'branch',
                'scope_id' => 42,
                'effect' => 'deny',
            ],
        ],
    ];

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/permissions', $payload)
        ->assertOk()
        ->assertJsonPath('data.user_id', $subject->id)
        ->assertJsonCount(2, 'data.assignments');

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/permissions', $payload)
        ->assertOk();

    $this->withToken('test-access-token')
        ->getJson('/api/v1/users/'.$subject->id.'/permissions')
        ->assertOk()
        ->assertJsonCount(2, 'data.assignments')
        ->assertJsonPath('data.assignments.0.permission_id', $globalPermission->id)
        ->assertJsonPath('data.assignments.0.effect', 'allow');

    $this->assertDatabaseHas('user_permissions', [
        'user_id' => $subject->id,
        'permission_id' => $globalPermission->id,
        'scope_type' => 'global',
        'scope_id' => 0,
        'effect' => 'allow',
    ]);
    $this->assertDatabaseHas('user_permissions', [
        'user_id' => $subject->id,
        'permission_id' => $branchPermission->id,
        'scope_type' => 'branch',
        'scope_id' => 42,
        'effect' => 'deny',
    ]);
    $this->assertDatabaseCount('auth_audit_logs', 1);
    $audit = AuthAuditLog::query()->firstOrFail();
    expect($audit->action)->toBe('user.permissions.replace')
        ->and($audit->subject_id)->toBe((string) $subject->id)
        ->and($audit->new_values['assignments'])->toBe([
            ['permission_id' => $globalPermission->id, 'scope_type' => 'global', 'scope_id' => null, 'effect' => 'allow'],
            ['permission_id' => $branchPermission->id, 'scope_type' => 'branch', 'scope_id' => 42, 'effect' => 'deny'],
        ]);
});

it('rejects invalid permission scopes and duplicate assignment keys', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    $permission = Permission::factory()->create();
    bindUserPermissionAssignmentClaims($actor, [
        ['code' => 'permissions.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/permissions', [
            'assignments' => [[
                'permission_id' => $permission->id,
                'scope_type' => 'branch',
                'effect' => 'allow',
            ]],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['assignments.0.scope_id']);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/permissions', [
            'assignments' => [
                ['permission_id' => $permission->id, 'scope_type' => 'global', 'effect' => 'allow'],
                ['permission_id' => $permission->id, 'scope_type' => 'global', 'effect' => 'deny'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['assignments.1.permission_id']);

    $this->assertDatabaseCount('user_permissions', 0);
    $this->assertDatabaseCount('auth_audit_logs', 0);
});
