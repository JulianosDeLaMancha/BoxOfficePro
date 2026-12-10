<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

/**
 * Whether Boxoffice Live counts the tickets on the day of the showtime or on the day of the sale.
 */
enum BoliveTicketTarget: string
{
    case Showtime = 'SHOWTIME';
    case Sale = 'SALE';
}
