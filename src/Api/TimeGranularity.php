<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

enum TimeGranularity: string
{
    case Days = 'DAYS';
    case Hours = 'HOURS';
}
