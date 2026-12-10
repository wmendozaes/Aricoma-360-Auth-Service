<?php

use App\Models\AuthAuditLog;
use App\Models\User;
use App\Services\Auth\AccessTokenVerifier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function bindAuthAuditQueryClaims(User $actor, array $permissions): void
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

it('requires a global audit.view permission to query security events', function (): void {
    $this->getJson('/api/v1/audit-logs')->assertUnauthorized();

    $actor = User::factory()->create();
    bindAuthAuditQueryClaims($actor, [
        ['code' => 'audit.view', 'scope_type' => 'branch', 'scope_id' => 17],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/audit-logs')
        ->assertForbidden();
});

it('filters audit events by resource and action and returns pagination metadata', function (): void {
    $actor = User::factory()->create();
    $userSubject = User::factory()->create();
    AuthAuditLog::factory()->create([
        'actor_user_id' => $actor->id,
        'subject_user_id' => $userSubject->id,
        'subject_type' => 'user',
        'subject_id' => (string) $userSubject->id,
        'action' => 'user.create',
        'created_at' => now()->subDay(),
    ]);
    $roleEvent = AuthAuditLog::factory()->create([
        'actor_user_id' => $actor->id,
        'subject_user_id' => null,
        'subject_type' => 'role',
        'subject_id' => '12',
        'action' => 'role.create',
        'created_at' => now(),
    ]);
    bindAuthAuditQueryClaims($actor, [
        ['code' => 'audit.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/audit-logs?subject_type=role&action=role.create&per_page=5')
        ->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.id', $roleEvent->id)
        ->assertJsonPath('data.items.0.subject_type', 'role')
        ->assertJsonPath('data.pagination.per_page', 5)
        ->assertJsonPath('data.pagination.total', 1);
});

it('validates audit query pagination and date range', function (): void {
    $actor = User::factory()->create();
    bindAuthAuditQueryClaims($actor, [
        ['code' => 'audit.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/audit-logs?per_page=500')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/audit-logs?from=2026-12-10&to=2026-12-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['to']);
});
