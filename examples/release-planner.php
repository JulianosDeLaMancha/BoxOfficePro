#!/usr/bin/env php
<?php

declare(strict_types=1);

use Xylis\BoxOfficePro\Api\ReleasePlanner;

require __DIR__.'/bootstrap.php';

run($argv, [
    'week' => [
        'The releases of a country, day by day',
        static fn (string $from = 'today', string $to = '+6 days', string $countryCode = 'FR', string $locale = 'fr_FR', string $studioId = ''): array => new ReleasePlanner(client())->week(new DateTimeImmutable($from), new DateTimeImmutable($to), $countryCode, $locale, nullIfEmpty($studioId)),
    ],
    'studios' => [
        'The studios with a column in the release calendar of a country',
        static fn (string $countryCode = 'FR'): array => new ReleasePlanner(client())->studioList($countryCode),
    ],
    'week-history' => [
        'The top movies of the ISO week of the date, in each of the yearCount years before',
        static function (string $date = 'today', string $yearCount = '10', string $countryCode = 'FR', string $locale = 'fr_FR', string $movieCount = '10'): array {
            $day = new DateTimeImmutable($date);
            $year = (int) $day->format('o');

            return new ReleasePlanner(client())->weekHistory((int) $day->format('W'), $year - (int) $yearCount, $year - 1, $countryCode, $locale, (int) $movieCount);
        },
    ],
    'movie-media' => [
        'The poster, trailer and videos of a movie, by global id',
        static fn (string $movieId, string $locale = 'fr_FR'): ?array => new ReleasePlanner(client())->movieMedia($movieId, $locale),
    ],
]);
