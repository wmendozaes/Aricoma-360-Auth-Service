<?php

use App\Models\AuthAuditLog;
use App\Models\User;
use App\Models\UserBranch;
use App\Services\Auth\AccessTokenVerifier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function bindUserBranchAssignmentClaims(User $actor, array $permissions): void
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

it('returns 401 when no bearer token is provided for branch assignments', function (): void {
    $this->getJson('/api/v1/users/1/branches')
        ->assertUnauthorized()
        ->assertJsonPath('success', false);
});

it('returns 403 for a branch-scoped assignment grant before validating the payload', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    bindUserBranchAssignmentClaims($actor, [
        ['code' => 'users.branches.assign', 'scope_type' => 'branch', 'scope_id' => 17],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/branches', [])
        ->assertForbidden()
        ->assertJsonPath('success', false);

    $this->assertDatabaseCount('user_branches', 0);
    $this->assertDatabaseCount('auth_audit_logs', 0);
});

it('returns only active branch assignments to users with view permission', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    UserBranch::factory()->for($subject)->create(['branch_id' => 17]);
    UserBranch::factory()->for($subject)->create([
        'branch_id' => 29,
        'is_active' => false,
    ]);
    bindUserBranchAssignmentClaims($actor, [
        ['code' => 'users.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/users/'.$subject->id.'/branches')
        ->assertOk()
        ->assertJsonPath('data.user_id', $subject->id)
        ->assertJsonPath('data.branch_ids', [17]);
});

it('replaces active assignments and audits the actor and changed branch ids', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    UserBranch::factory()->for($subject)->create([
        'branch_id' => 11,
        'assigned_by' => $actor->id,
    ]);
    UserBranch::factory()->for($subject)->create([
        'branch_id' => 22,
        'assigned_by' => $actor->id,
    ]);
    UserBranch::factory()->for($subject)->create([
        'branch_id' => 33,
        'is_active' => false,
    ]);
    bindUserBranchAssignmentClaims($actor, [
        ['code' => 'users.branches.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/branches', ['branch_ids' => [22, 33, 44]])
        ->assertOk()
        ->assertJsonPath('data.user_id', $subject->id)
        ->assertJsonPath('data.branch_ids', [22, 33, 44]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/branches', ['branch_ids' => [44, 33, 22]])
        ->assertOk()
        ->assertJsonPath('data.branch_ids', [22, 33, 44]);

    $this->assertDatabaseHas('user_branches', [
        'user_id' => $subject->id,
        'branch_id' => 11,
        'is_active' => false,
    ]);
    $this->assertDatabaseHas('user_branches', [
        'user_id' => $subject->id,
        'branch_id' => 33,
        'is_active' => true,
        'assigned_by' => $actor->id,
    ]);
    $this->assertDatabaseHas('user_branches', [
        'user_id' => $subject->id,
        'branch_id' => 44,
        'is_active' => true,
        'assigned_by' => $actor->id,
    ]);

    $audit = AuthAuditLog::query()->firstOrFail();
    $this->assertDatabaseCount('auth_audit_logs', 1);

    expect($audit->actor_user_id)->toBe($actor->id)
        ->and($audit->subject_user_id)->toBe($subject->id)
        ->and($audit->action)->toBe('user.branches.replace')
        ->and($audit->old_values)->toBe(['branch_ids' => [11, 22]])
        ->and($audit->new_values)->toBe(['branch_ids' => [22, 33, 44]]);
});

it('returns 422 for invalid branch ids without changing assignments', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    UserBranch::factory()->for($subject)->create(['branch_id' => 17]);
    bindUserBranchAssignmentClaims($actor, [
        ['code' => 'users.branches.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/branches', ['branch_ids' => [0, 0]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['branch_ids.0', 'branch_ids.1']);

    $this->assertDatabaseHas('user_branches', [
        'user_id' => $subject->id,
        'branch_id' => 17,
        'is_active' => true,
    ]);
    $this->assertDatabaseCount('auth_audit_logs', 0);
});

it('allows an empty branch list to revoke all active assignments', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    UserBranch::factory()->for($subject)->create(['branch_id' => 17]);
    bindUserBranchAssignmentClaims($actor, [
        ['code' => 'users.branches.assign', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id.'/branches', ['branch_ids' => []])
        ->assertOk()
        ->assertJsonPath('data.branch_ids', []);

    $this->assertDatabaseHas('user_branches', [
        'user_id' => $subject->id,
        'branch_id' => 17,
        'is_active' => false,
    ]);
    $this->assertDatabaseCount('auth_audit_logs', 1);
});

it('returns 404 when the requested user does not exist', function (): void {
    $actor = User::factory()->create();
    bindUserBranchAssignmentClaims($actor, [
        ['code' => 'users.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/users/999999/branches')
        ->assertNotFound()
        ->assertJsonPath('success', false);
});
