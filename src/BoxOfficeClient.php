<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Xylis\BoxOfficePro\Exception\AuthenticationException;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;
use Xylis\BoxOfficePro\Exception\GraphQLException;
use Xylis\BoxOfficePro\Exception\HttpException;
use Xylis\BoxOfficePro\Exception\UnexpectedResponseException;

final class BoxOfficeClient
{
    public const string DEFAULT_API_HOST = 'https://boapp-api.boxoffice.com';

    private readonly Transport $transport;
    private readonly Authenticator $authenticator;

    /**
     * @param CacheItemPoolInterface|null $tokenCache shares the token between processes, which saves a login per PHP-FPM request
     */
    public function __construct(
        string $email,
        #[\SensitiveParameter]
        string $password,
        ClientInterface $httpClient,
        RequestFactoryInterface $requestFactory,
        StreamFactoryInterface $streamFactory,
        ?CacheItemPoolInterface $tokenCache = null,
        string $apiHost = self::DEFAULT_API_HOST,
    ) {
        $this->transport = new Transport($httpClient, $requestFactory, $streamFactory, rtrim($apiHost, '/'));
        $this->authenticator = new Authenticator($email, $password, $this->transport, $tokenCache);
    }

    /**
     * Runs a query or a mutation.
     *
     * @param array<string, mixed> $variables
     *
     * @return array<mixed> the `data` member of the response
     *
     * @throws BoxOfficeExceptionInterface
     */
    public function execute(string $document, array $variables = []): array
    {
        $payload = ['query' => $document, 'variables' => (object) $variables];

        [$statusCode, $body] = $this->transport->postJson('/graphql', $payload, $this->authenticator->token());

        if (401 === $statusCode) {
            // the token can be revoked before its exp, by a password change for instance
            $this->authenticator->invalidate();
            [$statusCode, $body] = $this->transport->postJson('/graphql', $payload, $this->authenticator->token());

            if (401 === $statusCode) {
                throw AuthenticationException::tokenRejected($body);
            }
        }

        $data = \is_array($body['data'] ?? null) ? $body['data'] : null;
        $errorList = \is_array($body['errors'] ?? null) ? array_values(array_filter($body['errors'], is_array(...))) : [];

        // a validation error comes as HTTP 400 with `errors`
        if ([] !== $errorList) {
            throw new GraphQLException($errorList, $data);
        }

        if ($statusCode >= 300) {
            throw HttpException::errorStatus($statusCode, $body);
        }

        if (null === $data) {
            throw new UnexpectedResponseException("BoxOffice answered HTTP {$statusCode} without data nor errors.");
        }

        return $data;
    }
}
