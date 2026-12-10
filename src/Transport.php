<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Xylis\BoxOfficePro\Exception\HttpException;

/**
 * @internal
 */
final readonly class Transport
{
    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        public string $apiHost,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{int, array<mixed>|null} the status code and the decoded JSON body, null when the body is not JSON
     *
     * @throws HttpException when no response comes back
     */
    public function postJson(string $path, array $payload, ?string $token = null): array
    {
        $request = $this->requestFactory->createRequest('POST', "{$this->apiHost}{$path}")
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->streamFactory->createStream(json_encode($payload, \JSON_THROW_ON_ERROR)));

        if (null !== $token) {
            $request = $request->withHeader('Authorization', "Bearer {$token}");
        }

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw HttpException::networkError($exception);
        }

        $body = json_decode((string) $response->getBody(), true);

        return [$response->getStatusCode(), \is_array($body) ? $body : null];
    }
}
