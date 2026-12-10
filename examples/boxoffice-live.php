#!/usr/bin/env php
<?php

declare(strict_types=1);

use Xylis\BoxOfficePro\Api\BoxofficeLive;
use Xylis\BoxOfficePro\Api\StatsType;
use Xylis\BoxOfficePro\Api\TicketTarget;
use Xylis\BoxOfficePro\Api\TimeGranularity;

require __DIR__.'/bootstrap.php';

// every command fails with a GraphQL error on an account without the Boxoffice Live product
run($argv, [
    'showtimes' => [
        'The tickets of a movie in a theater, per showtime',
        static fn (string $theaterId, string $movieId, string $from = 'yesterday', string $to = 'yesterday'): ?array => new BoxofficeLive(client())->liveShowtimeList($theaterId, $movieId, new DateTimeImmutable($from), new DateTimeImmutable($to)),
    ],
    'ranking' => [
        'The movies by ticket count; ticketTarget: SHOWTIME or SALE',
        static fn (string $from = 'yesterday', string $to = 'yesterday', string $ticketTarget = 'SHOWTIME', string $locale = 'fr_FR'): ?array => new BoxofficeLive(client())->ranking(new DateTimeImmutable($from), new DateTimeImmutable($to), TicketTarget::from(strtoupper($ticketTarget)), locale: $locale),
    ],
    'time-series' => [
        'The tickets per day or hour; type: MOVIE, THEATER or CIRCUIT; granularity: DAYS or HOURS',
        static fn (string $from = 'yesterday', string $to = 'yesterday', string $type = 'MOVIE', string $granularity = 'DAYS', string $ticketTarget = 'SHOWTIME'): ?array => new BoxofficeLive(client())->ticketsTimeSeries(
            new DateTimeImmutable($from),
            new DateTimeImmutable($to),
            StatsType::from(strtoupper($type)),
            TimeGranularity::from(strtoupper($granularity)),
            TicketTarget::from(strtoupper($ticketTarget)),
        ),
    ],
    'ongoing' => [
        'The movies on release in a country, by ticket count',
        static fn (string $from = 'yesterday', string $to = 'yesterday', string $countryCode = 'FR', string $locale = 'fr_FR', string $first = '20'): ?array => new BoxofficeLive(client())->ongoingMovieList(new DateTimeImmutable($from), new DateTimeImmutable($to), $countryCode, $locale, (int) $first),
    ],
]);
