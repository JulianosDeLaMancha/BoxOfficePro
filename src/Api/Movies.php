<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;

/**
 * Movies, with their main release, cast and localized title in a country.
 *
 * @throws BoxOfficeExceptionInterface from every method
 */
final readonly class Movies
{
    public function __construct(
        private BoxOfficeClient $client,
    ) {
    }

    /**
     * @param string      $countryCode ISO 3166-1 alpha-2 for the main release, in any case: the API ignores an uppercase one
     * @param string|null $locale      fr_FR for instance, for the localized title and synopsis
     *
     * @return array<mixed>|null null when no movie has this id
     */
    public function movie(string $movieId, string $countryCode, ?string $locale = null, int $castingCount = 10): ?array
    {
        $data = Operation::run($this->client, 'movies/Movie', [
            'movieId' => $movieId,
            'countryCode' => strtolower($countryCode),
            'locale' => $locale,
            'castingCount' => $castingCount,
        ]);

        return Operation::objectAt($data, 'viewer', 'movie');
    }

    /**
     * @param string $countryCode ISO 3166-1 alpha-2, in any case
     *
     * @return list<array<mixed>> ordered by release in the country
     */
    public function search(string $query, string $countryCode, ?string $locale = null, int $first = 20, int $castingCount = 10): array
    {
        $data = Operation::run($this->client, 'movies/MovieSearch', [
            'query' => $query,
            'countryCode' => strtolower($countryCode),
            'locale' => $locale,
            'first' => $first,
            'castingCount' => $castingCount,
        ]);

        return Operation::pluck(Operation::listAt($data, 'viewer', 'search'), 'movie');
    }
}
