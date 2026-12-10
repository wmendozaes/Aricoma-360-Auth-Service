<?php

use App\Models\RefreshToken;
use App\Models\User;
use App\Models\UserSession;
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

    if ($privateKeyPath === false
        || $publicKeyPath === false
        || file_put_contents($privateKeyPath, $privateKey) === false
        || file_put_contents($publicKeyPath, $keyDetails['key']) === false) {
        throw new RuntimeException('Unable to prepare JWT test key files.');
    }

    config([
        'auth_tokens.issuer' => 'https://auth.example.test',
        'auth_tokens.audience' => 'aricoma-pos',
        'auth_tokens.private_key_path' => $privateKeyPath,
        'auth_tokens.public_key_path' => $publicKeyPath,
        'auth_tokens.key_id' => 'test-key-1',
        'auth_tokens.access_ttl_seconds' => 900,
        'auth_tokens.refresh_ttl_days' => 7,
        'auth_tokens.cookie_secure' => false,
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

it('rotates a refresh token and issues a verifiable access token', function (): void {
    $user = User::factory()->create([
        'email' => 'refresh@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk();

    $cookies = [];

    foreach ($login->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }

    expect($cookies)->toHaveKey('aricoma_refresh_token')
        ->and($cookies)->toHaveKey('aricoma_refresh_csrf')
        ->and($login->json('data.access_token'))->toBeString()
        ->and(RefreshToken::query()->count())->toBe(1);

    $initialRefresh = RefreshToken::query()->firstOrFail();

    expect($initialRefresh->token_hash)
        ->toBe(hash_hmac('sha256', $cookies['aricoma_refresh_token'], (string) config('app.key')))
        ->and($initialRefresh->csrf_hash)
        ->toBe(hash_hmac('sha256', $cookies['aricoma_refresh_csrf'], (string) config('app.key')));

    $refresh = $this
        ->withCredentials()
        ->withUnencryptedCookie('aricoma_refresh_token', $cookies['aricoma_refresh_token'])
        ->withUnencryptedCookie('aricoma_refresh_csrf', $cookies['aricoma_refresh_csrf'])
        ->withHeader('X-CSRF-Token', $cookies['aricoma_refresh_csrf'])
        ->postJson('/api/v1/auth/refresh')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.token_type', 'Bearer');

    expect($refresh->json('data.access_token'))->toBeString()
        ->and(RefreshToken::query()->count())->toBe(2)
        ->and(RefreshToken::query()->whereNotNull('consumed_at')->count())->toBe(1)
        ->and(UserSession::query()->count())->toBe(1);
});

it('does not issue refresh tokens for a deactivated user', function (): void {
    $user = User::factory()->create([
        'email' => 'deactivated@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk();

    $cookies = [];

    foreach ($login->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }

    $user->forceFill(['is_active' => false])->saveOrFail();

    $this
        ->withCredentials()
        ->withUnencryptedCookie('aricoma_refresh_token', $cookies['aricoma_refresh_token'])
        ->withUnencryptedCookie('aricoma_refresh_csrf', $cookies['aricoma_refresh_csrf'])
        ->withHeader('X-CSRF-Token', $cookies['aricoma_refresh_csrf'])
        ->postJson('/api/v1/auth/refresh')
        ->assertUnauthorized()
        ->assertJsonPath('success', false);

    expect(RefreshToken::query()->whereNotNull('revoked_at')->count())->toBe(1)
        ->and(UserSession::query()->whereNotNull('revoked_at')->count())->toBe(1);
});

it('revokes a whole refresh family when an consumed token is reused', function (): void {
    $user = User::factory()->create([
        'email' => 'reuse@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk();

    $initialCookies = [];

    foreach ($login->headers->getCookies() as $cookie) {
        $initialCookies[$cookie->getName()] = $cookie->getValue();
    }

    $firstRefresh = $this
        ->withCredentials()
        ->withUnencryptedCookie('aricoma_refresh_token', $initialCookies['aricoma_refresh_token'])
        ->withUnencryptedCookie('aricoma_refresh_csrf', $initialCookies['aricoma_refresh_csrf'])
        ->withHeader('X-CSRF-Token', $initialCookies['aricoma_refresh_csrf'])
        ->postJson('/api/v1/auth/refresh')
        ->assertOk();

    $rotatedCookies = [];

    foreach ($firstRefresh->headers->getCookies() as $cookie) {
        $rotatedCookies[$cookie->getName()] = $cookie->getValue();
    }

    $reuse = $this
        ->withCredentials()
        ->withUnencryptedCookie('aricoma_refresh_token', $initialCookies['aricoma_refresh_token'])
        ->withUnencryptedCookie('aricoma_refresh_csrf', $initialCookies['aricoma_refresh_csrf'])
        ->withHeader('X-CSRF-Token', $initialCookies['aricoma_refresh_csrf'])
        ->postJson('/api/v1/auth/refresh')
        ->assertUnauthorized()
        ->assertJsonPath('success', false);

    expect($reuse->json('errors.refresh_token.0'))->toBe('Refresh token inválido, expirado o reutilizado.')
        ->and(RefreshToken::query()->whereNotNull('revoked_at')->count())->toBeGreaterThan(0)
        ->and(UserSession::query()->whereNotNull('revoked_at')->count())->toBe(1)
        ->and($rotatedCookies)->toHaveKey('aricoma_refresh_token');
});

it('closes the current session and clears refresh cookies', function (): void {
    $user = User::factory()->create([
        'email' => 'logout@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorseBattery!2026',
    ])->assertOk();

    $cookies = [];

    foreach ($login->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }

    $logout = $this
        ->withCredentials()
        ->withUnencryptedCookie('aricoma_refresh_token', $cookies['aricoma_refresh_token'])
        ->withUnencryptedCookie('aricoma_refresh_csrf', $cookies['aricoma_refresh_csrf'])
        ->withHeader('X-CSRF-Token', $cookies['aricoma_refresh_csrf'])
        ->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(UserSession::query()->whereNotNull('revoked_at')->count())->toBe(1)
        ->and(RefreshToken::query()->whereNotNull('revoked_at')->count())->toBe(1)
        ->and($logout->headers->get('Set-Cookie'))->toContain('aricoma_refresh_token');
});

it('closes every session belonging to the refresh-token user', function (): void {
    $user = User::factory()->create([
        'email' => 'logout-all@example.test',
        'password' => 'CorrectHorseBattery!2026',
    ]);

    $logins = [];

    for ($loginIndex = 0; $loginIndex < 2; $loginIndex++) {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'CorrectHorseBattery!2026',
        ])->assertOk();

        $cookies = [];

        foreach ($login->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }

        $logins[] = $cookies;
    }

    $logoutAll = $this
        ->withCredentials()
        ->withUnencryptedCookie('aricoma_refresh_token', $logins[1]['aricoma_refresh_token'])
        ->withUnencryptedCookie('aricoma_refresh_csrf', $logins[1]['aricoma_refresh_csrf'])
        ->withHeader('X-CSRF-Token', $logins[1]['aricoma_refresh_csrf'])
        ->postJson('/api/v1/auth/logout/all')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(UserSession::query()->where('user_id', $user->getKey())->whereNotNull('revoked_at')->count())->toBe(2)
        ->and(RefreshToken::query()->where('user_id', $user->getKey())->whereNotNull('revoked_at')->count())->toBe(2)
        ->and($logoutAll->headers->get('Set-Cookie'))->toContain('aricoma_refresh_token');
});
