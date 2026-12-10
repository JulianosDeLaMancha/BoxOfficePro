<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Exception;

final class MfaRequiredException extends AuthenticationException
{
    public function __construct()
    {
        parent::__construct('The BoxOffice account requires a TOTP code after login, which this client does not support.');
    }
}
