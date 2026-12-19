<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Firebase\JWT\JWT;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class JwtTokenService
{
    public function __construct(private Repository $config) {}

    public function issue(User $user, UserSession $session, int $issuedAt, int $expiresAt): string
    {
        $keyId = $this->requiredConfigString('key_id');
        $keySet = $this->configuredKeySet();
        $activeKey = $keySet[$keyId] ?? null;

        if (! is_array($activeKey) || ! isset($activeKey['private_key_path'])) {
            throw new RuntimeException('The active JWT key must have a private key path configured.');
        }

        $privateKey = openssl_pkey_get_private(
            $this->readKeyPath($activeKey['private_key_path'], 'private_key_path'),
        );

        if ($privateKey === false) {
            throw new RuntimeException('The configured JWT private key is invalid.');
        }

        $privateDetails = openssl_pkey_get_details($privateKey);
        $publicDetails = $this->publicKeyDetails($keyId);

        if (
            $privateDetails === false
            || $privateDetails['type'] !== OPENSSL_KEYTYPE_RSA
            || $privateDetails['bits'] < 2048
            || $privateDetails['rsa']['n'] !== $publicDetails['rsa']['n']
            || $privateDetails['rsa']['e'] !== $publicDetails['rsa']['e']
        ) {
            throw new RuntimeException('The configured JWT key pair is invalid or does not match.');
        }

        $issuer = $this->requiredConfigString('issuer');
        $audience = $this->requiredConfigString('audience');
        $ttl = (int) $this->config->get('auth_tokens.access_ttl_seconds');

        if ($ttl < 1 || $expiresAt <= $issuedAt) {
            throw new RuntimeException('The configured JWT access-token lifetime is invalid.');
        }

        return JWT::encode([
            'iss' => $issuer,
            'aud' => $audience,
            'sub' => (string) $user->getKey(),
            'jti' => (string) Str::uuid(),
            'sid' => (string) $session->getKey(),
            'roles' => $this->roleClaims($user),
            'permissions' => $this->permissionClaims($user),
            'branch_ids' => $this->branchIds($user),
            'authorization_limits' => $this->authorizationLimitClaims($user),
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $expiresAt,
        ], $privateKey, 'RS256', $keyId);
    }

    /**
     * @return array{keys: list<array{kty: string, use: string, alg: string, kid: string, n: string, e: string}>}
     */
    public function jwks(): array
    {
        $keys = [];

        foreach ($this->configuredKeySet() as $keyId => $_key) {
            $details = $this->publicKeyDetails($keyId);
            $keys[] = [
                'kty' => 'RSA',
                'use' => 'sig',
                'alg' => 'RS256',
                'kid' => $keyId,
                'n' => $this->base64UrlEncode($details['rsa']['n']),
                'e' => $this->base64UrlEncode($details['rsa']['e']),
            ];
        }

        return [
            'keys' => $keys,
        ];
    }

    public function publicKeyForVerification(): string
    {
        return $this->publicKeyForKeyId($this->requiredConfigString('key_id'))
            ?? throw new RuntimeException('The configured JWT signing key is not available.');
    }

    public function publicKeyForKeyId(string $keyId): ?string
    {
        $keySet = $this->configuredKeySet();
        $key = $keySet[$keyId] ?? null;

        if (! is_array($key)) {
            return null;
        }

        [$publicKey] = $this->publicKeyMaterial($keyId);

        return $publicKey;
    }

    /**
     * @return array<string, mixed>
     */
    private function roleClaims(User $user): array
    {
        $roles = $user->roles()
            ->where('roles.is_active', true)
            ->orderBy('roles.code')
            ->orderBy('user_roles.scope_type')
            ->orderBy('user_roles.scope_id')
            ->get();

        return $roles->map(fn (Role $role): array => [
            'code' => $role->code,
            'scope_type' => $role->pivot->scope_type,
            'scope_id' => $this->scopeId($role->pivot->scope_type, $role->pivot->scope_id),
        ])->all();
    }

    /**
     * @return array<int, array{code: string, scope_type: string, scope_id: int|null}>
     */
    private function permissionClaims(User $user): array
    {
        $grants = [];
        $roles = $user->roles()
            ->where('roles.is_active', true)
            ->with(['permissions' => fn ($query) => $query->where('permissions.is_active', true)])
            ->get();

        foreach ($roles as $role) {
            foreach ($role->permissions as $permission) {
                $scopeType = $role->pivot->scope_type;
                $scopeId = $this->scopeId($scopeType, $role->pivot->scope_id);
                $key = $this->permissionKey($permission->code, $scopeType, $scopeId);

                $grants[$key] = [
                    'code' => $permission->code,
                    'scope_type' => $scopeType,
                    'scope_id' => $scopeId,
                ];
            }
        }

        $directPermissions = $user->permissions()
            ->where('permissions.is_active', true)
            ->get();

        foreach ($directPermissions as $permission) {
            $scopeType = $permission->pivot->scope_type;
            $scopeId = $this->scopeId($scopeType, $permission->pivot->scope_id);
            $key = $this->permissionKey($permission->code, $scopeType, $scopeId);

            if ($permission->pivot->effect === 'deny') {
                unset($grants[$key]);
            } elseif ($permission->pivot->effect === 'allow') {
                $grants[$key] = [
                    'code' => $permission->code,
                    'scope_type' => $scopeType,
                    'scope_id' => $scopeId,
                ];
            } else {
                throw new RuntimeException('A user permission has an unsupported effect.');
            }
        }

        ksort($grants, SORT_STRING);

        return array_values($grants);
    }

    /**
     * @return list<int>
     */
    private function branchIds(User $user): array
    {
        return $user->branchAssignments()
            ->where('is_active', true)
            ->orderBy('branch_id')
            ->pluck('branch_id')
            ->map(static fn (int|string $branchId): int => (int) $branchId)
            ->all();
    }

    /**
     * @return list<array{role: string, branch_id: int, action: string, maximum_percent: string|null, maximum_amount: string|null, maximum_quantity: string|null}>
     */
    private function authorizationLimitClaims(User $user): array
    {
        $roles = $user->roles()
            ->where('roles.is_active', true)
            ->with(['permissions' => fn ($query) => $query->where('permissions.is_active', true)])
            ->select(['roles.id', 'roles.code'])
            ->distinct()
            ->orderBy('roles.code')
            ->get()
            ->unique('id')
            ->values();
        $storedLimits = DB::table('role_authorization_limits')
            ->whereIn('role_id', $roles->pluck('id'))
            ->orderBy('role_authorization_limits.branch_id')
            ->orderBy('role_authorization_limits.action')
            ->get();
        $limitsByRoleAndScope = $storedLimits->keyBy(static fn (object $limit): string => implode(':', [
            $limit->role_id,
            $limit->branch_id,
            $limit->action,
        ]));
        $claims = [];
        $actions = [
            'discount' => 'sales.discount',
            'cancel_sale' => 'sales.cancel',
            'inventory_adjustment' => 'inventory.adjust',
            'cash_difference' => 'cash.reconcile',
        ];

        foreach ($roles as $role) {
            foreach ($actions as $action => $permissionCode) {
                if (! $role->permissions->contains('code', $permissionCode)) {
                    continue;
                }

                $scopes = $storedLimits
                    ->where('role_id', $role->id)
                    ->where('action', $action)
                    ->pluck('branch_id')
                    ->map(static fn (int|string $branchId): int => (int) $branchId)
                    ->unique()
                    ->push(0)
                    ->unique()
                    ->sort()
                    ->values();

                foreach ($scopes as $branchId) {
                    $limit = $limitsByRoleAndScope->get(implode(':', [$role->id, $branchId, $action]));
                    $claims[] = [
                        'role' => $role->code,
                        'branch_id' => $branchId,
                        'action' => $action,
                        'maximum_percent' => $limit?->maximum_percent === null ? null : (string) $limit->maximum_percent,
                        'maximum_amount' => $limit?->maximum_amount === null ? null : (string) $limit->maximum_amount,
                        'maximum_quantity' => $limit?->maximum_quantity === null ? null : (string) $limit->maximum_quantity,
                    ];
                }
            }
        }

        return $claims;
    }

    private function scopeId(string $scopeType, int|string $scopeId): ?int
    {
        return $scopeType === 'global' ? null : (int) $scopeId;
    }

    private function permissionKey(string $code, string $scopeType, ?int $scopeId): string
    {
        return implode("\0", [$code, $scopeType, (string) ($scopeId ?? '')]);
    }

    private function publicKeyDetails(string $keyId): array
    {
        [, $details] = $this->publicKeyMaterial($keyId);

        return $details;
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function publicKeyMaterial(string $keyId): array
    {
        $key = $this->configuredKeySet()[$keyId] ?? null;

        if (! is_array($key) || ! isset($key['public_key_path'])) {
            throw new RuntimeException('The configured JWT public key is missing or unreadable.');
        }

        $publicKey = $this->readKeyPath($key['public_key_path'], 'public_key_path');
        $publicKeyResource = openssl_pkey_get_public($publicKey);

        if ($publicKeyResource === false) {
            throw new RuntimeException('The configured JWT public key is invalid.');
        }

        $details = openssl_pkey_get_details($publicKeyResource);

        if ($details === false
            || $details['type'] !== OPENSSL_KEYTYPE_RSA
            || $details['bits'] < 2048
            || ! isset($details['rsa']['n'], $details['rsa']['e'])) {
            throw new RuntimeException('The configured JWT public key must be an RSA key of at least 2048 bits.');
        }

        return [$publicKey, $details];
    }

    private function readKeyPath(mixed $path, string $keyName): string
    {
        if (! is_string($path) || trim($path) === '') {
            throw new RuntimeException('The configured JWT '.$keyName.' is missing or unreadable.');
        }

        if (! $this->isAbsolutePath($path)) {
            $path = base_path($path);
        }

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('The configured JWT '.$keyName.' is missing or unreadable.');
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('The configured JWT '.$keyName.' could not be read.');
        }

        return $contents;
    }

    /**
     * @return array<string, array{private_key_path?: string, public_key_path: string}>
     */
    private function configuredKeySet(): array
    {
        $configuredKeySet = $this->config->get('auth_tokens.key_set');

        if ($configuredKeySet === null || (is_string($configuredKeySet) && trim($configuredKeySet) === '')) {
            return [
                $this->requiredConfigString('key_id') => [
                    'private_key_path' => $this->config->get('auth_tokens.private_key_path'),
                    'public_key_path' => $this->config->get('auth_tokens.public_key_path'),
                ],
            ];
        }

        if (! is_string($configuredKeySet)) {
            throw new RuntimeException('The configured JWT key set must be a JSON object.');
        }

        $keySet = json_decode($configuredKeySet, true);

        if (! is_array($keySet) || $keySet === [] || array_is_list($keySet)) {
            throw new RuntimeException('The configured JWT key set must be a non-empty JSON object.');
        }

        $validatedKeySet = [];

        foreach ($keySet as $keyId => $key) {
            if (! is_string($keyId) || trim($keyId) === ''
                || ! is_array($key)
                || ! is_string($key['public_key_path'] ?? null)
                || trim($key['public_key_path']) === ''
                || (array_key_exists('private_key_path', $key)
                    && (! is_string($key['private_key_path']) || trim($key['private_key_path']) === ''))) {
                throw new RuntimeException('The configured JWT key set contains an invalid key entry.');
            }

            $validatedKeySet[$keyId] = $key;
        }

        return $validatedKeySet;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }

    private function requiredConfigString(string $key): string
    {
        $value = $this->config->get('auth_tokens.'.$key);

        if (! is_string($value) || trim($value) === '') {
            throw new RuntimeException('The JWT configuration value '.$key.' is required.');
        }

        return $value;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
