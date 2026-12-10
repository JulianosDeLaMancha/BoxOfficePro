<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Exception;

class AuthenticationException extends \RuntimeException implements BoxOfficeExceptionInterface
{
    /**
     * @param array<mixed>|null $body
     */
    public static function loginRefused(int $statusCode, ?array $body): self
    {
        $message = \is_string($body['message'] ?? null) ? $body['message'] : 'no token in the response';

        return new self("BoxOffice refused the login (HTTP {$statusCode}): {$message}");
    }

    /**
     * @param array<mixed>|null $body
     */
    public static function tokenRejected(?array $body): self
    {
        $message = \is_string($body['message'] ?? null) ? $body['message'] : 'HTTP 401';

        return new self("BoxOffice rejected a token fresh from login: {$message}");
    }
}
