<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;

/**
 * Showtimes of a theater, and the showtimes top ten of a country.
 *
 * @throws BoxOfficeExceptionInterface from every method
 */
final readonly class Showtimes
{
    public function __construct(
        private BoxOfficeClient $client,
    ) {
    }

    /**
     * @param \DateTimeInterface $from    only its date counts
     * @param \DateTimeInterface $to      only its date counts
     * @param string             $locale  fr_FR for instance, for the localized movie titles
     * @param string|null        $movieId a global id from Movies: the API ignores a raw id
     *
     * @return list<array<mixed>> `startsAt` is in the local time of the theater, without offset
     */
    public function theaterShowtimeList(string $theaterId, \DateTimeInterface $from, \DateTimeInterface $to, string $locale, ?string $movieId = null): array
    {
        $data = Operation::run($this->client, 'showtimes/TheaterShowtimeList', [
            'theaterId' => $theaterId,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'locale' => $locale,
            'movieId' => $movieId,
        ]);

        return Operation::listAt($data, 'viewer', 'theater', 'dataapiShowtimes');
    }

    /**
     * @param string|null $countryCode ISO 3166-1 alpha-2, in any case
     *
     * @return list<array<mixed>> empty for an account without the showtimes analysis product
     */
    public function topTen(\DateTimeInterface $startDate, \DateTimeInterface $endDate, ?string $countryCode = null): array
    {
        $data = Operation::run($this->client, 'showtimes/TopTen', [
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
            'countryCode' => null === $countryCode ? null : strtolower($countryCode),
        ]);

        return Operation::listAt($data, 'viewer', 'showtimesTopTen');
    }
}
