<?php

namespace App\Services\Auth;

use App\Models\UserSession;
use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use stdClass;
use UnexpectedValueException;

class AccessTokenVerifier
{
    public function __construct(private JwtTokenService $tokens) {}

    public function verify(string $token): stdClass
    {
        $issuer = config('auth_tokens.issuer');
        $audience = config('auth_tokens.audience');
        $activeKeyId = config('auth_tokens.key_id');

        if (! is_string($issuer) || trim($issuer) === ''
            || ! is_string($audience) || trim($audience) === ''
            || ! is_string($activeKeyId) || trim($activeKeyId) === '') {
            throw new AccessTokenConfigurationException('The Auth access-token settings are incomplete.');
        }

        $header = $this->decodeHeader($token);

        if (($header->alg ?? null) !== 'RS256'
            || ! is_string($header->kid ?? null)
            || $header->kid === '') {
            throw new InvalidAccessTokenException('The access-token signing header is invalid.');
        }

        try {
            $publicKey = $this->tokens->publicKeyForKeyId($header->kid);
        } catch (RuntimeException $exception) {
            throw new AccessTokenConfigurationException(
                'The Auth access-token verification key is unavailable.',
                previous: $exception,
            );
        }

        if ($publicKey === null) {
            throw new InvalidAccessTokenException('The access-token signing key is unknown.');
        }

        try {
            $claims = JWT::decode($token, new Key($publicKey, 'RS256'));
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException $exception) {
            throw new InvalidAccessTokenException('The access token is invalid or expired.', previous: $exception);
        }

        if (! $claims instanceof stdClass) {
            throw new InvalidAccessTokenException('The access-token claims are invalid.');
        }

        $this->validateClaims($claims, $issuer, $audience);

        $userId = (int) $claims->sub;
        $sessionIsActive = UserSession::query()
            ->whereKey($claims->sid)
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->where('access_expires_at', '>', now())
            ->whereHas('user', static function (Builder $query): void {
                $query->where('is_active', true);
            })
            ->exists();

        if (! $sessionIsActive) {
            throw new InvalidAccessTokenException('The access-token session is not active.');
        }

        return $claims;
    }

    private function decodeHeader(string $token): stdClass
    {
        $segments = explode('.', $token);

        if (count($segments) !== 3) {
            throw new InvalidAccessTokenException('The access-token format is invalid.');
        }

        try {
            $header = JWT::jsonDecode(JWT::urlsafeB64Decode($segments[0]));
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException $exception) {
            throw new InvalidAccessTokenException('The access-token header is invalid.', previous: $exception);
        }

        if (! $header instanceof stdClass) {
            throw new InvalidAccessTokenException('The access-token header is invalid.');
        }

        return $header;
    }

    private function validateClaims(stdClass $claims, string $issuer, string $audience): void
    {
        $audiences = is_string($claims->aud ?? null)
            ? [$claims->aud]
            : ($claims->aud ?? null);
        $subjectId = filter_var($claims->sub ?? null, FILTER_VALIDATE_INT);

        if (($claims->iss ?? null) !== $issuer
            || ! is_array($audiences)
            || ! in_array($audience, $audiences, true)
            || $subjectId === false
            || $subjectId < 1
            || ! is_string($claims->sid ?? null)
            || ! Str::isUuid($claims->sid)
            || ! is_string($claims->jti ?? null)
            || ! Str::isUuid($claims->jti)
            || ! $this->hasValidScopedClaims($claims->roles ?? null)
            || ! $this->hasValidScopedClaims($claims->permissions ?? null)
            || ! $this->hasValidBranchIds($claims->branch_ids ?? null)
            || ! is_numeric($claims->iat ?? null)
            || ! is_numeric($claims->nbf ?? null)
            || ! is_numeric($claims->exp ?? null)
            || (float) $claims->iat > now()->getTimestamp()
            || (float) $claims->nbf > now()->getTimestamp()
            || (float) $claims->exp <= now()->getTimestamp()) {
            throw new InvalidAccessTokenException('The access-token claims are invalid.');
        }
    }

    private function hasValidScopedClaims(mixed $items): bool
    {
        if (! is_array($items) || ! array_is_list($items)) {
            return false;
        }

        foreach ($items as $item) {
            if (! $item instanceof stdClass
                || ! is_string($item->code ?? null)
                || $item->code === ''
                || ! is_string($item->scope_type ?? null)
                || $item->scope_type === ''
                || (! is_null($item->scope_id ?? null)
                    && (! is_int($item->scope_id) || $item->scope_id < 1))) {
                return false;
            }
        }

        return true;
    }

    private function hasValidBranchIds(mixed $branchIds): bool
    {
        if (! is_array($branchIds) || ! array_is_list($branchIds)) {
            return false;
        }

        foreach ($branchIds as $branchId) {
            if (! is_int($branchId) || $branchId < 1) {
                return false;
            }
        }

        return true;
    }
}
