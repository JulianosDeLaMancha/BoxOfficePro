<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;

/**
 * Release calendar of a country, studios, box-office history of a week, and movie media.
 *
 * @throws BoxOfficeExceptionInterface from every method
 */
final readonly class ReleasePlanner
{
    public function __construct(
        private BoxOfficeClient $client,
    ) {
    }

    /**
     * @param string $countryCode ISO 3166-1 alpha-2, in any case
     * @param string $locale      fr_FR for instance
     *
     * @return list<array{date: mixed, releaseList: list<array<mixed>>}> the days with releases, and their movie releases
     */
    public function week(\DateTimeInterface $from, \DateTimeInterface $to, string $countryCode, string $locale, ?string $studioId = null): array
    {
        $data = Operation::run($this->client, 'release-planner/Week', [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'countryCode' => strtolower($countryCode),
            'locale' => $locale,
            'studioId' => $studioId,
        ]);

        return array_map(
            static fn (array $day): array => [
                'date' => $day['date'] ?? null,
                'releaseList' => Operation::pluck(Operation::listAt($day, 'releases'), 'movieRelease'),
            ],
            Operation::listAt($data, 'viewer', 'calendar', 'releaseDays'),
        );
    }

    /**
     * @param string $countryCode ISO 3166-1 alpha-2, in any case
     *
     * @return list<array<mixed>> the studios with a column in the calendar of the country
     */
    public function studioList(string $countryCode): array
    {
        $data = Operation::run($this->client, 'release-planner/StudioList', ['countryCode' => strtolower($countryCode)]);

        return Operation::listAt($data, 'viewer', 'calendar', 'studiosColumns');
    }

    /**
     * The top movies of an ISO week over past years, as the web app shows them for the 10 years before.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 for the release shown with each movie, in any case
     *
     * @return list<array<mixed>> one item per year, with its `sum` and its `movies`
     */
    public function weekHistory(int $week, int $startYear, int $stopYear, string $countryCode, string $locale, int $movieCount = 10): array
    {
        $data = Operation::run($this->client, 'release-planner/WeekHistory', [
            'week' => $week,
            'startYear' => $startYear,
            'stopYear' => $stopYear,
            'movieCount' => $movieCount,
            'countryCode' => strtolower($countryCode),
            'locale' => $locale,
        ]);

        return Operation::listAt($data, 'viewer', 'boxOfficeHistory');
    }

    /**
     * @return array<mixed>|null the poster, and the trailer and videos of the localized movie
     */
    public function movieMedia(string $movieId, string $locale): ?array
    {
        $data = Operation::run($this->client, 'release-planner/MovieMedia', ['movieId' => $movieId, 'locale' => $locale]);

        return Operation::objectAt($data, 'viewer', 'movie');
    }
}
