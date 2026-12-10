#!/usr/bin/env php
<?php

declare(strict_types=1);

use Xylis\BoxOfficePro\Api\Showtimes;

require __DIR__.'/bootstrap.php';

run($argv, [
    'theater' => [
        'The showtimes of a theater, of one movie when given',
        static fn (string $theaterId, string $from = 'today', string $to = '+6 days', string $locale = 'fr_FR', string $movieId = ''): array => new Showtimes(client())->theaterShowtimeList($theaterId, new DateTimeImmutable($from), new DateTimeImmutable($to), $locale, nullIfEmpty($movieId)),
    ],
    'top-ten' => [
        'The showtimes top ten of a country, empty without the showtimes analysis product',
        static fn (string $startDate = '-7 days', string $endDate = 'yesterday', string $countryCode = 'FR'): array => new Showtimes(client())->topTen(new DateTimeImmutable($startDate), new DateTimeImmutable($endDate), nullIfEmpty($countryCode)),
    ],
]);
