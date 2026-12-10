#!/usr/bin/env php
<?php

declare(strict_types=1);

use Xylis\BoxOfficePro\Api\Movies;

require __DIR__.'/bootstrap.php';

run($argv, [
    'search' => [
        'Movies whose title matches the query, with their release in the country',
        static fn (string $query, string $countryCode = 'FR', string $locale = 'fr_FR', string $first = '20'): array => new Movies(client())->search($query, $countryCode, $locale, (int) $first),
    ],
    'movie' => [
        'One movie, by global id, with its release in the country and its cast',
        static fn (string $movieId, string $countryCode = 'FR', string $locale = 'fr_FR'): ?array => new Movies(client())->movie($movieId, $countryCode, $locale),
    ],
]);
