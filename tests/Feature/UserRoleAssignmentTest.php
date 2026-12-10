<?php

use App\Models\AuthAuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AccessTokenVerifier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function bindUserRoleAssignmentClaims(User $actor, array $permissions): void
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

it('replaces user role assignments across global and branch scopes and audits effective changes', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    $oldRole = Role::factory()->create(['code' => 'OLD_ROLE']);
    $globalRole = Role::factory()->create(['code' => 'GLOBAL_ROLE']);
    $branchRole = Role::factory()->create(['code' => 'BRANCH_ROLE']);
    $subject->roles()->attach($oldRole, [
        'scope_type' => 'global',
        'scope_id' => 0,
    ]);
    bindUserRoleAssignmentClaims($actor, [
        ['code' => 'roles.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $payload = [
        'assignments' => [
            ['role_id' => $globalRole->id, 'scope_type' => 'global'],
            ['role_id' => $branchRole->id, 'scope_type' => 'branch', 'scope_id' => 42],
        ],
    ];

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/roles', $payload)
        ->assertOk()
        ->assertJsonPath('data.user_id', $subject->id)
        ->assertJsonCount(2, 'data.assignments');

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/roles', $payload)
        ->assertOk();

    $this->assertDatabaseHas('user_roles', [
        'user_id' => $subject->id,
        'role_id' => $globalRole->id,
        'scope_type' => 'global',
        'scope_id' => 0,
    ]);
    $this->assertDatabaseHas('user_roles', [
        'user_id' => $subject->id,
        'role_id' => $branchRole->id,
        'scope_type' => 'branch',
        'scope_id' => 42,
    ]);
    $this->assertDatabaseMissing('user_roles', [
        'user_id' => $subject->id,
        'role_id' => $oldRole->id,
    ]);

    $this->assertDatabaseCount('auth_audit_logs', 1);
    $audit = AuthAuditLog::query()->firstOrFail();
    expect($audit->actor_user_id)->toBe($actor->id)
        ->and($audit->subject_type)->toBe('user')
        ->and($audit->subject_id)->toBe((string) $subject->id)
        ->and($audit->action)->toBe('user.roles.replace')
        ->and($audit->new_values['assignments'])->toBe([
            ['role_id' => $globalRole->id, 'scope_type' => 'global', 'scope_id' => null],
            ['role_id' => $branchRole->id, 'scope_type' => 'branch', 'scope_id' => 42],
        ]);
});

it('preserves system role assignments and does not permit granting system roles', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    $systemRole = Role::factory()->create([
        'code' => 'SUPER_ADMIN',
        'is_system' => true,
    ]);
    $customRole = Role::factory()->create(['code' => 'CASHIER']);
    $subject->roles()->attach($systemRole, [
        'scope_type' => 'global',
        'scope_id' => 0,
    ]);
    bindUserRoleAssignmentClaims($actor, [
        ['code' => 'roles.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/roles', [
            'assignments' => [
                ['role_id' => $customRole->id, 'scope_type' => 'global'],
            ],
        ])
        ->assertOk();

    $this->assertDatabaseHas('user_roles', [
        'user_id' => $subject->id,
        'role_id' => $systemRole->id,
        'scope_type' => 'global',
        'scope_id' => 0,
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/roles', [
            'assignments' => [
                ['role_id' => $systemRole->id, 'scope_type' => 'global'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['assignments.0.role_id']);
});

it('rejects invalid role scopes and duplicate role assignment scopes without writing audit data', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    $role = Role::factory()->create(['code' => 'BRANCH_ROLE']);
    bindUserRoleAssignmentClaims($actor, [
        ['code' => 'roles.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/roles', [
            'assignments' => [
                ['role_id' => $role->id, 'scope_type' => 'branch'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['assignments.0.scope_id']);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/roles', [
            'assignments' => [
                ['role_id' => $role->id, 'scope_type' => 'global'],
                ['role_id' => $role->id, 'scope_type' => 'global'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['assignments.1.role_id']);

    $this->assertDatabaseCount('user_roles', 0);
    $this->assertDatabaseCount('auth_audit_logs', 0);
});
