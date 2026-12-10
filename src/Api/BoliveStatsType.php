<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

enum BoliveStatsType: string
{
    case Movie = 'MOVIE';
    case Theater = 'THEATER';
    case Circuit = 'CIRCUIT';
}
