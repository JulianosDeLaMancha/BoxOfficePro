<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Live;

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\Psr18Client;
use Xylis\BoxOfficePro\Authenticator;
use Xylis\BoxOfficePro\BoxOfficeClient;

/**
 * Runs against the real API, with BOXOFFICE_EMAIL and BOXOFFICE_PASSWORD,
 * or with a token from the web app in BOXOFFICE_TOKEN, put in the token cache so that no login happens.
 */
abstract class LiveTestCase extends TestCase
{
    protected static function client(): BoxOfficeClient
    {
        $email = self::env('BOXOFFICE_EMAIL') ?? 'token-only@example.invalid';
        $password = self::env('BOXOFFICE_PASSWORD') ?? '';
        $token = self::env('BOXOFFICE_TOKEN');

        if (null === $token && '' === $password) {
            self::markTestSkipped('Set BOXOFFICE_EMAIL and BOXOFFICE_PASSWORD, or BOXOFFICE_TOKEN, to run the live tests.');
        }

        $tokenCache = new ArrayAdapter();
        if (null !== $token) {
            $tokenCache->save($tokenCache->getItem(Authenticator::cacheKey(BoxOfficeClient::DEFAULT_API_HOST, $email))->set($token));
        }

        $factory = new Psr17Factory();
        $httpClient = new Psr18Client(null, $factory, $factory);

        return new BoxOfficeClient($email, $password, $httpClient, $httpClient, $httpClient, $tokenCache);
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);

        return \is_string($value) && '' !== $value ? $value : null;
    }
}
