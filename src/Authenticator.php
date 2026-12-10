<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro;

use Psr\Cache\CacheItemPoolInterface;
use Xylis\BoxOfficePro\Exception\AuthenticationException;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;
use Xylis\BoxOfficePro\Exception\MfaRequiredException;

/**
 * Logs in with email and password, and keeps the JWT until its `exp` claim:
 * the API has no refresh token, so the web app logs in again too.
 *
 * @internal
 */
final class Authenticator
{
    private const int EXPIRY_LEEWAY_SECONDS = 30;

    private ?string $token = null;

    public function __construct(
        private readonly string $email,
        #[\SensitiveParameter]
        private readonly string $password,
        private readonly Transport $transport,
        private readonly ?CacheItemPoolInterface $tokenCache = null,
    ) {
    }

    /**
     * @throws BoxOfficeExceptionInterface
     */
    public function token(): string
    {
        if (null !== $this->token && !self::isExpired($this->token)) {
            return $this->token;
        }

        $cacheItem = $this->tokenCache?->getItem(self::cacheKey($this->transport->apiHost, $this->email));
        $cachedToken = $cacheItem?->get();
        if (\is_string($cachedToken) && !self::isExpired($cachedToken)) {
            return $this->token = $cachedToken;
        }

        $this->token = $this->login();

        if (null !== $this->tokenCache && null !== $cacheItem) {
            $expiresAt = new \DateTimeImmutable()->setTimestamp(self::expiryOf($this->token));
            $this->tokenCache->save($cacheItem->set($this->token)->expiresAt($expiresAt));
        }

        return $this->token;
    }

    public function invalidate(): void
    {
        $this->token = null;
        $this->tokenCache?->deleteItem(self::cacheKey($this->transport->apiHost, $this->email));
    }

    private function login(): string
    {
        [$statusCode, $body] = $this->transport->postJson('/login', [
            'email' => self::normalizedEmail($this->email),
            'password' => $this->password,
        ]);

        $token = $body['token'] ?? null;
        if ($statusCode >= 300 || !\is_string($token) || '' === $token) {
            throw AuthenticationException::loginRefused($statusCode, $body);
        }

        self::expiryOf($token);
        if (!self::isFullyAuthenticated(self::claimsOf($token))) {
            throw new MfaRequiredException();
        }

        return $token;
    }

    /**
     * Same test as the web app: without it, the token only opens the TOTP step.
     *
     * @param array<mixed> $claims
     */
    private static function isFullyAuthenticated(array $claims): bool
    {
        $mfaIsEnabled = $claims['mfaIsEnabled'] ?? null;

        return false === $mfaIsEnabled
            || (true === $mfaIsEnabled && false === ($claims['mfaIsRequired'] ?? null) && false === ($claims['totpIsEnabled'] ?? null))
            || (true === $mfaIsEnabled && true === ($claims['totpUserIsLoggedIn'] ?? null));
    }

    private static function isExpired(string $token): bool
    {
        return self::expiryOf($token) - self::EXPIRY_LEEWAY_SECONDS <= time();
    }

    private static function expiryOf(string $token): int
    {
        $expiry = self::claimsOf($token)['exp'] ?? null;
        if (!\is_int($expiry)) {
            throw new AuthenticationException('The BoxOffice token has no exp claim.');
        }

        return $expiry;
    }

    /**
     * Reads the payload without checking the signature: the client only needs `exp` and the MFA claims.
     *
     * @return array<mixed>
     */
    private static function claimsOf(string $token): array
    {
        $payload = base64_decode(strtr(explode('.', $token)[1] ?? '', '-_', '+/'), true);
        $claims = false === $payload ? null : json_decode($payload, true);

        if (!\is_array($claims)) {
            throw new AuthenticationException('The BoxOffice token is not a JWT.');
        }

        return $claims;
    }

    public static function cacheKey(string $apiHost, string $email): string
    {
        return 'boxoffice_pro.token.'.hash('xxh128', "{$apiHost}|".self::normalizedEmail($email));
    }

    private static function normalizedEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}
