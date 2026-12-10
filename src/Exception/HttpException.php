<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Exception;

use Psr\Http\Client\ClientExceptionInterface;

final class HttpException extends \RuntimeException implements BoxOfficeExceptionInterface
{
    /**
     * @param int|null          $statusCode null when no response came back
     * @param array<mixed>|null $body       decoded JSON body, null when it is not JSON
     */
    public function __construct(
        string $message,
        public readonly ?int $statusCode = null,
        public readonly ?array $body = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function networkError(ClientExceptionInterface $exception): self
    {
        return new self("BoxOffice is unreachable: {$exception->getMessage()}", previous: $exception);
    }

    /**
     * @param array<mixed>|null $body
     */
    public static function errorStatus(int $statusCode, ?array $body): self
    {
        $message = \is_string($body['message'] ?? null) ? $body['message'] : 'no message';

        return new self("BoxOffice answered HTTP {$statusCode}: {$message}", $statusCode, $body);
    }
}
