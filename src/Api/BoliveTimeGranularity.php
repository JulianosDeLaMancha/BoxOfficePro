<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

enum BoliveTimeGranularity: string
{
    case Days = 'DAYS';
    case Hours = 'HOURS';
}
