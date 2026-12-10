<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Exception;

/**
 * The response does not have the shape the client expects, which usually means BoxOffice changed its API.
 */
final class UnexpectedResponseException extends \RuntimeException implements BoxOfficeExceptionInterface
{
}
