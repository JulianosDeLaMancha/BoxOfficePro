#!/usr/bin/env php
<?php

declare(strict_types=1);

use Xylis\BoxOfficePro\Api\Theaters;

require __DIR__.'/bootstrap.php';

run($argv, [
    'search' => [
        'Theaters whose name or city matches the query',
        static fn (string $query, string $first = '20'): array => new Theaters(client())->search($query, (int) $first),
    ],
    'theater' => [
        'One theater, by global id (VGhlYXRlcjpQNDgzNw== for instance)',
        static fn (string $theaterId): ?array => new Theaters(client())->theater($theaterId),
    ],
    'related' => [
        'The theaters the account manages',
        static fn (): array => new Theaters(client())->relatedTheaterList(),
    ],
    'circuit-search' => [
        'Circuits (chains) whose name matches the query, in a country when given',
        static fn (string $query, string $countryCode = '', string $first = '20'): array => new Theaters(client())->circuitSearch($query, nullIfEmpty($countryCode), (int) $first),
    ],
    'circuit-theaters' => [
        'The theaters of a circuit, by global id',
        static fn (string $circuitId): array => new Theaters(client())->circuitTheaterList($circuitId),
    ],
    'groups' => [
        'The custom theater groups of a company, by the id that client.php viewer gives',
        static fn (string $companyId): array => new Theaters(client())->theaterGroupList($companyId),
    ],
]);
