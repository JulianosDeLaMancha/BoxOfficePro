<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\MockResponse;
use Xylis\BoxOfficePro\BoxOfficeClient;

final class MockApi
{
    /**
     * @param list<MockResponse> $responseList answered in order
     */
    public static function client(array $responseList, ?CacheItemPoolInterface $tokenCache = null): BoxOfficeClient
    {
        $factory = new Psr17Factory();
        $httpClient = new Psr18Client(new MockHttpClient($responseList), $factory, $factory);

        return new BoxOfficeClient('Jane.Doe@Example.com ', 'secret', $httpClient, $httpClient, $httpClient, $tokenCache);
    }

    /**
     * @param array<string, mixed> $claims overrides the default claims of an account without MFA
     */
    public static function token(int $expiresIn = 3600, array $claims = []): string
    {
        $claims += [
            'mfaIsEnabled' => false,
            'mfaIsRequired' => false,
            'totpIsEnabled' => false,
            'totpUserIsLoggedIn' => false,
            'iat' => time(),
            'exp' => time() + $expiresIn,
        ];

        return implode('.', [
            self::base64Url(['alg' => 'HS256', 'typ' => 'JWT']),
            self::base64Url($claims),
            'signature',
        ]);
    }

    public static function login(?string $token = null): MockResponse
    {
        return self::json(['token' => $token ?? self::token()]);
    }

    /**
     * @param array<mixed> $body
     */
    public static function json(array $body, int $statusCode = 200): MockResponse
    {
        return new MockResponse(json_encode($body, \JSON_THROW_ON_ERROR), [
            'http_code' => $statusCode,
            'response_headers' => ['Content-Type' => 'application/json'],
        ]);
    }

    /**
     * @return array<mixed>
     */
    public static function requestBody(MockResponse $response): array
    {
        $decoded = json_decode(self::rawRequestBody($response), true);

        return \is_array($decoded) ? $decoded : [];
    }

    public static function rawRequestBody(MockResponse $response): string
    {
        $body = $response->getRequestOptions()['body'] ?? null;

        return \is_string($body) ? $body : '';
    }

    /**
     * @return list<string> "Name: value" lines
     */
    public static function requestHeaderList(MockResponse $response): array
    {
        $headerList = $response->getRequestOptions()['headers'] ?? null;

        return \is_array($headerList) ? array_values(array_filter($headerList, is_string(...))) : [];
    }

    /**
     * @param array<mixed> $value
     */
    private static function base64Url(array $value): string
    {
        return rtrim(strtr(base64_encode(json_encode($value, \JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }
}
