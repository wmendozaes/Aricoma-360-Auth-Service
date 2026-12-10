<?php

use App\Models\LoginAttempt;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBranch;
use App\Models\UserSession;
use App\Services\Auth\AccessTokenVerifier;
use Database\Seeders\AuthAccessSeeder;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

$jwtKeyFiles = [];

beforeEach(function () use (&$jwtKeyFiles): void {
    $opensslConfigPath = tempnam(sys_get_temp_dir(), 'aricoma-openssl-config-');

    if ($opensslConfigPath === false
        || file_put_contents($opensslConfigPath, "[req]\ndistinguished_name=req_dn\n[req_dn]\n") === false) {
        throw new RuntimeException('Unable to create the OpenSSL test configuration.');
    }

    $jwtKeyFiles = [$opensslConfigPath];

    $keyPair = openssl_pkey_new([
        'config' => $opensslConfigPath,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
        'private_key_bits' => 2048,
    ]);

    if (
        $keyPair === false
        || ! openssl_pkey_export($keyPair, $privateKey, null, ['config' => $opensslConfigPath])
    ) {
        throw new RuntimeException('Unable to generate a JWT test key pair.');
    }

    $keyDetails = openssl_pkey_get_details($keyPair);

    if ($keyDetails === false) {
        throw new RuntimeException('Unable to read the JWT test key pair.');
    }

    $privateKeyPath = tempnam(sys_get_temp_dir(), 'aricoma-jwt-private-');
    $publicKeyPath = tempnam(sys_get_temp_dir(), 'aricoma-jwt-public-');

    if ($privateKeyPath !== false) {
        $jwtKeyFiles[] = $privateKeyPath;
    }

    if ($publicKeyPath !== false) {
        $jwtKeyFiles[] = $publicKeyPath;
    }

    if ($privateKeyPath === false || $publicKeyPath === false) {
        throw new RuntimeException('Unable to create temporary JWT test key files.');
    }

    if (file_put_contents($privateKeyPath, $privateKey) === false
        || file_put_contents($publicKeyPath, $keyDetails['key']) === false) {
        throw new RuntimeException('Unable to write the JWT test key files.');
    }

    config([
        'auth_tokens.issuer' => 'https://auth.example.test',
        'auth_tokens.audience' => 'aricoma-pos',
        'auth_tokens.private_key_path' => $privateKeyPath,
        'auth_tokens.public_key_path' => $publicKeyPath,
        'auth_tokens.key_id' => 'test-key-1',
        'auth_tokens.access_ttl_seconds' => 900,
        'auth_tokens.login.rate_limit_per_identity_ip' => 100,
    ]);
});

afterEach(function () use (&$jwtKeyFiles): void {
    foreach ($jwtKeyFiles as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    $jwtKeyFiles = [];
});

it('issues a verifiable scoped JWT and publishes only its public key', function (): void {
    $user = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);
    $role = Role::factory()->create(['code' => 'BRANCH_MANAGER']);
    $deniedPermission = Permission::factory()->create(['code' => 'sales.create']);
    $allowedPermission = Permission::factory()->create(['code' => 'reports.view']);

    $role->permissions()->attach($deniedPermission);
    $user->roles()->attach($role, [
        'scope_type' => 'branch',
        'scope_id' => 42,
    ]);
    $user->permissions()->attach($deniedPermission, [
        'scope_type' => 'branch',
        'scope_id' => 42,
        'effect' => 'deny',
    ]);
    $user->permissions()->attach($allowedPermission, [
        'scope_type' => 'branch',
        'scope_id' => 42,
        'effect' => 'allow',
    ]);
    UserBranch::query()->create([
        'user_id' => $user->getKey(),
        'branch_id' => 42,
        'is_active' => true,
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => 'ADMIN@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.expires_in', 900);

    $accessToken = $login->json('data.access_token');
    $publicKey = file_get_contents(config('auth_tokens.public_key_path'));
    $claims = JWT::decode($accessToken, new Key($publicKey, 'RS256'));

    expect($claims->iss)->toBe('https://auth.example.test')
        ->and($claims->aud)->toBe('aricoma-pos')
        ->and($claims->sub)->toBe((string) $user->getKey())
        ->and($claims->sid)->toBe($login->json('data.session.id'))
        ->and($claims->jti)->toBeString()
        ->and($claims->roles[0]->code)->toBe('BRANCH_MANAGER')
        ->and($claims->roles[0]->scope_type)->toBe('branch')
        ->and($claims->roles[0]->scope_id)->toBe(42)
        ->and($claims->branch_ids)->toBe([42]);

    $permissionCodes = array_map(
        static fn (stdClass $permission): string => $permission->code,
        $claims->permissions,
    );

    expect($permissionCodes)->toContain('reports.view')
        ->not->toContain('sales.create');

    $jwks = $this->getJson('/api/v1/auth/jwks')
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=300, public')
        ->assertJsonPath('keys.0.kty', 'RSA')
        ->assertJsonPath('keys.0.alg', 'RS256')
        ->assertJsonPath('keys.0.kid', 'test-key-1')
        ->assertJsonMissingPath('keys.0.d');

    $keyDetails = openssl_pkey_get_details(openssl_pkey_get_public($publicKey));
    $expectedModulus = rtrim(strtr(base64_encode($keyDetails['rsa']['n']), '+/', '-_'), '=');

    expect($jwks->json('keys.0.n'))->toBe($expectedModulus)
        ->and(UserSession::query()->count())->toBe(1)
        ->and(LoginAttempt::query()->where('succeeded', true)->count())->toBe(1);
});

it('keeps old JWTs verifiable while publishing and issuing with the rotated key', function () use (&$jwtKeyFiles): void {
    $user = User::factory()->create([
        'email' => 'rotate@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);
    $oldPublicKeyPath = config('auth_tokens.public_key_path');
    $oldLogin = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk();
    $oldAccessToken = $oldLogin->json('data.access_token');

    $keyPair = openssl_pkey_new([
        'config' => $jwtKeyFiles[0],
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
        'private_key_bits' => 2048,
    ]);
    if ($keyPair === false
        || ! openssl_pkey_export($keyPair, $privateKey, null, ['config' => $jwtKeyFiles[0]])) {
        throw new RuntimeException('Unable to generate the rotated JWT test key pair.');
    }

    $keyDetails = openssl_pkey_get_details($keyPair);
    if ($keyDetails === false) {
        throw new RuntimeException('Unable to read the rotated JWT test key pair.');
    }

    $privateKeyPath = tempnam(sys_get_temp_dir(), 'aricoma-jwt-rotated-private-');
    $publicKeyPath = tempnam(sys_get_temp_dir(), 'aricoma-jwt-rotated-public-');
    if ($privateKeyPath === false || $publicKeyPath === false) {
        throw new RuntimeException('Unable to create the rotated JWT test key files.');
    }
    $jwtKeyFiles[] = $privateKeyPath;
    $jwtKeyFiles[] = $publicKeyPath;

    if (file_put_contents($privateKeyPath, $privateKey) === false
        || file_put_contents($publicKeyPath, $keyDetails['key']) === false) {
        throw new RuntimeException('Unable to write the rotated JWT test key files.');
    }

    config([
        'auth_tokens.key_id' => 'test-key-2',
        'auth_tokens.key_set' => json_encode([
            'test-key-2' => [
                'private_key_path' => $privateKeyPath,
                'public_key_path' => $publicKeyPath,
            ],
            'test-key-1' => [
                'public_key_path' => $oldPublicKeyPath,
            ],
        ], JSON_THROW_ON_ERROR),
    ]);

    expect(app(AccessTokenVerifier::class)->verify($oldAccessToken)->sub)
        ->toBe((string) $user->getKey());

    $newLogin = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk();
    $newHeader = JWT::jsonDecode(JWT::urlsafeB64Decode(
        explode('.', $newLogin->json('data.access_token'))[0],
    ));

    expect($newHeader->kid)->toBe('test-key-2');

    $this->getJson('/api/v1/auth/jwks')
        ->assertOk()
        ->assertJsonCount(2, 'keys')
        ->assertJsonPath('keys.0.kid', 'test-key-2')
        ->assertJsonPath('keys.1.kid', 'test-key-1')
        ->assertJsonMissingPath('keys.0.d')
        ->assertJsonMissingPath('keys.1.d');
});

it('returns the same authentication failure for unknown, invalid and inactive users', function (): void {
    $user = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);

    $unknownUser = $this->postJson('/api/v1/auth/login', [
        'email' => 'missing@example.test',
        'password' => 'Incorrect!Password2026',
    ])->assertUnauthorized();

    $wrongPassword = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Incorrect!Password2026',
    ])->assertUnauthorized();

    $user->forceFill(['is_active' => false])->saveOrFail();

    $inactiveUser = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertUnauthorized();

    expect($unknownUser->json('errors.credentials.0'))
        ->toBe($wrongPassword->json('errors.credentials.0'))
        ->toBe($inactiveUser->json('errors.credentials.0'))
        ->toBe('Credenciales inválidas.')
        ->and(UserSession::query()->exists())->toBeFalse()
        ->and(LoginAttempt::query()->where('succeeded', true)->exists())->toBeFalse();
});

it('temporarily blocks repeated failed logins and records each failure', function (): void {
    $credentials = [
        'email' => 'missing@example.test',
        'password' => 'Incorrect!Password2026',
    ];

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson('/api/v1/auth/login', $credentials)->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', $credentials)
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.credentials.0', 'Credenciales inválidas o acceso temporalmente bloqueado.');

    expect(LoginAttempt::query()->count())->toBe(6)
        ->and(LoginAttempt::query()->where('succeeded', false)->count())->toBe(6)
        ->and(LoginAttempt::query()->whereNull('user_id')->count())->toBe(6);
});

it('returns structured validation errors for malformed login payloads', function (): void {
    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'not-an-email',
    ])->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'La solicitud no es válida.')
        ->assertJsonStructure(['errors' => ['email', 'password']]);

    expect($response->headers->get('X-Request-Id'))->toBe($response->json('meta.request_id'));
});

it('formats API rate-limit responses with the request id and retry header', function (): void {
    config(['auth_tokens.login.rate_limit_per_ip' => 2]);

    $payload = [
        'email' => 'not-an-email',
        'password' => 'not-used',
    ];

    $this->postJson('/api/v1/auth/login', $payload)->assertUnprocessable();
    $this->postJson('/api/v1/auth/login', $payload)->assertUnprocessable();

    $response = $this->postJson('/api/v1/auth/login', $payload)
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.rate_limit.0', 'Intenta nuevamente después de un momento.');

    expect($response->headers->get('X-Request-Id'))->toBe($response->json('meta.request_id'));
});

it('authorizes branch assignments with a signed token and rejects its revoked session', function (): void {
    $this->seed(AuthAccessSeeder::class);

    $admin = User::factory()->create([
        'email' => 'branch-admin@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);
    $subject = User::factory()->create();
    $role = Role::query()->where('code', 'SUPER_ADMIN')->firstOrFail();
    $admin->roles()->attach($role, [
        'scope_type' => 'global',
        'scope_id' => 0,
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $admin->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk();
    $accessToken = $login->json('data.access_token');

    $this->withToken($accessToken)
        ->putJson('/api/v1/users/'.$subject->id.'/branches', ['branch_ids' => [42]])
        ->assertOk()
        ->assertJsonPath('data.user_id', $subject->id)
        ->assertJsonPath('data.branch_ids', [42]);

    $this->assertDatabaseHas('user_branches', [
        'user_id' => $subject->id,
        'branch_id' => 42,
        'assigned_by' => $admin->id,
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('auth_audit_logs', [
        'actor_user_id' => $admin->id,
        'subject_user_id' => $subject->id,
        'action' => 'user.branches.replace',
    ]);

    $segments = explode('.', $accessToken);
    $segments[2] = str_repeat('A', strlen($segments[2]));

    $this->withToken(implode('.', $segments))
        ->getJson('/api/v1/users/'.$subject->id.'/branches')
        ->assertUnauthorized();

    UserSession::query()->findOrFail($login->json('data.session.id'))
        ->forceFill(['revoked_at' => now()])
        ->saveOrFail();

    $this->withToken($accessToken)
        ->getJson('/api/v1/users/'.$subject->id.'/branches')
        ->assertUnauthorized();
});
