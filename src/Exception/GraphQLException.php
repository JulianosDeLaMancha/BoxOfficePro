<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Exception;

final class GraphQLException extends \RuntimeException implements BoxOfficeExceptionInterface
{
    /**
     * @param list<array<mixed>> $errorList the `errors` member of the response
     * @param array<mixed>|null  $data      partial data returned along with the errors
     */
    public function __construct(
        public readonly array $errorList,
        public readonly ?array $data = null,
    ) {
        $first = $errorList[0] ?? [];
        $message = \is_string($first['message'] ?? null) ? $first['message'] : 'unknown error';
        $extensions = \is_array($first['extensions'] ?? null) ? $first['extensions'] : [];
        $code = $extensions['validationErrorCode'] ?? $extensions['code'] ?? null;
        $suffix = \is_string($code) ? " ({$code})" : '';
        $others = \count($errorList) > 1 ? \sprintf(' and %d other error(s)', \count($errorList) - 1) : '';

        parent::__construct("GraphQL error: {$message}{$suffix}{$others}");
    }
}
