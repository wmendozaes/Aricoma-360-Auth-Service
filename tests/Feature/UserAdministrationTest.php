<?php

use App\Models\AuthAuditLog;
use App\Models\RefreshToken;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Auth\AccessTokenVerifier;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;

uses(LazilyRefreshDatabase::class);

function bindUserAdministrationClaims(User $actor, array $permissions): void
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

it('requires authentication and the global users.view permission to list users', function (): void {
    $this->getJson('/api/v1/users')->assertUnauthorized();

    $actor = User::factory()->create();
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.view', 'scope_type' => 'branch', 'scope_id' => 17],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/users')
        ->assertForbidden();
});

it('lists users using a safe paginated response', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create(['name' => 'Aricoma Operator']);
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.view', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->getJson('/api/v1/users?search=Aricoma&per_page=5')
        ->assertOk()
        ->assertJsonPath('data.items.0.id', $subject->id)
        ->assertJsonPath('data.items.0.name', 'Aricoma Operator')
        ->assertJsonPath('data.pagination.per_page', 5)
        ->assertJsonMissingPath('data.items.0.password');
});

it('creates and audits a user without returning password data', function (): void {
    $actor = User::factory()->create();
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.create', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->postJson('/api/v1/users', [
            'name' => 'Operador Aricoma',
            'email' => '  OPERATOR@EXAMPLE.COM ',
            'password' => 'Strong-Password-482!',
            'password_confirmation' => 'Strong-Password-482!',
        ])
        ->assertCreated()
        ->assertJsonPath('data.email', 'operator@example.com')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonMissingPath('data.password');

    $user = User::query()->where('email', 'operator@example.com')->firstOrFail();
    expect($user->password)->not->toBe('Strong-Password-482!');

    $audit = AuthAuditLog::query()->firstOrFail();
    expect($audit->actor_user_id)->toBe($actor->id)
        ->and($audit->subject_user_id)->toBe($user->id)
        ->and($audit->action)->toBe('user.create')
        ->and($audit->new_values)->toBe([
            'name' => 'Operador Aricoma',
            'email' => 'operator@example.com',
            'is_active' => true,
        ]);
});

it('rejects weak passwords and duplicate email addresses without creating users', function (): void {
    $actor = User::factory()->create();
    $existing = User::factory()->create(['email' => 'taken@example.com']);
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.create', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->postJson('/api/v1/users', [
            'name' => 'New User',
            'email' => $existing->email,
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);

    expect(User::query()->count())->toBe(2);
    $this->assertDatabaseCount('auth_audit_logs', 0);
});

it('updates user profile details and audits the old and new values', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create([
        'name' => 'Before',
        'email' => 'before@example.com',
    ]);
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.update', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->putJson('/api/v1/users/'.$subject->id, [
            'name' => 'After',
            'email' => 'AFTER@EXAMPLE.COM',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'After')
        ->assertJsonPath('data.email', 'after@example.com');

    $audit = AuthAuditLog::query()->firstOrFail();
    expect($audit->actor_user_id)->toBe($actor->id)
        ->and($audit->subject_user_id)->toBe($subject->id)
        ->and($audit->action)->toBe('user.update')
        ->and($audit->old_values)->toBe([
            'name' => 'Before',
            'email' => 'before@example.com',
        ])
        ->and($audit->new_values)->toBe([
            'name' => 'After',
            'email' => 'after@example.com',
        ]);
});

it('deactivates a user, revokes sessions and refresh tokens, and audits the change', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    $sessionId = (string) Str::uuid();
    $refreshTokenId = (string) Str::uuid();
    UserSession::query()->create([
        'id' => $sessionId,
        'user_id' => $subject->id,
        'started_at' => now(),
        'last_activity_at' => now(),
        'access_expires_at' => now()->addMinutes(15),
    ]);
    RefreshToken::query()->create([
        'id' => $refreshTokenId,
        'user_id' => $subject->id,
        'session_id' => $sessionId,
        'family_id' => (string) Str::uuid(),
        'token_hash' => hash('sha256', 'test-refresh-token'),
        'csrf_hash' => hash('sha256', 'test-csrf-token'),
        'expires_at' => now()->addDays(7),
    ]);
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.deactivate', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->patchJson('/api/v1/users/'.$subject->id.'/deactivate')
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseHas('users', ['id' => $subject->id, 'is_active' => false]);
    expect(UserSession::query()->findOrFail($sessionId)->revoked_at)->not->toBeNull()
        ->and(RefreshToken::query()->findOrFail($refreshTokenId)->revoked_at)->not->toBeNull();
    $this->assertDatabaseHas('auth_audit_logs', [
        'actor_user_id' => $actor->id,
        'subject_user_id' => $subject->id,
        'action' => 'user.deactivate',
    ]);
});

it('activates an inactive user with an audit event', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create(['is_active' => false]);
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.activate', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->patchJson('/api/v1/users/'.$subject->id.'/activate')
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->assertDatabaseHas('users', ['id' => $subject->id, 'is_active' => true]);
    $this->assertDatabaseHas('auth_audit_logs', [
        'actor_user_id' => $actor->id,
        'subject_user_id' => $subject->id,
        'action' => 'user.activate',
    ]);
});

it('does not allow deactivating the current actor or the last active super administrator', function (): void {
    $actor = User::factory()->create();
    $subject = User::factory()->create();
    $superAdmin = Role::factory()->create([
        'code' => 'SUPER_ADMIN',
        'is_system' => true,
    ]);
    $subject->roles()->attach($superAdmin, [
        'scope_type' => 'global',
        'scope_id' => 0,
    ]);
    bindUserAdministrationClaims($actor, [
        ['code' => 'users.deactivate', 'scope_type' => 'global', 'scope_id' => null],
    ]);

    $this->withToken('test-access-token')
        ->patchJson('/api/v1/users/'.$actor->id.'/deactivate')
        ->assertStatus(409);

    $this->withToken('test-access-token')
        ->patchJson('/api/v1/users/'.$subject->id.'/deactivate')
        ->assertStatus(409);

    $this->assertDatabaseHas('users', ['id' => $actor->id, 'is_active' => true]);
    $this->assertDatabaseHas('users', ['id' => $subject->id, 'is_active' => true]);
    $this->assertDatabaseCount('auth_audit_logs', 0);
});
