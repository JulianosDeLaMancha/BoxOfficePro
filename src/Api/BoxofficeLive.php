<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;

/**
 * Ticket sales of Boxoffice Live: an account without this product gets a GraphQLException.
 *
 * A range covers whole cinema days, which start at 3:00 like in the web app:
 * from 2026-12-09 to 2026-12-10 means from 2026-12-09T03:00:00 to 2026-12-11T03:00:00.
 *
 * @throws BoxOfficeExceptionInterface from every method
 */
final readonly class BoxofficeLive
{
    public function __construct(
        private BoxOfficeClient $client,
    ) {
    }

    /**
     * @return array<mixed>|null the `total` and the showtimes in `edges`
     */
    public function liveShowtimeList(string $theaterId, string $movieId, \DateTimeInterface $from, \DateTimeInterface $to): ?array
    {
        $data = Operation::run($this->client, 'bolive/LiveShowtimeList', [
            'theaterId' => $theaterId,
            'movieId' => $movieId,
            ...self::cinemaDayRange($from, $to),
        ]);

        return Operation::objectAt($data, 'viewer', 'bolive', 'showtimes');
    }

    /**
     * @return array<mixed>|null the `total` and the movies in `edges`, by ticket count
     */
    public function ranking(\DateTimeInterface $from, \DateTimeInterface $to, BoliveTicketTarget $ticketTarget = BoliveTicketTarget::Showtime, ?BoliveFilters $filters = null, ?string $locale = null): ?array
    {
        $data = Operation::run($this->client, 'bolive/Ranking', [
            ...self::cinemaDayRange($from, $to),
            'ticketTarget' => $ticketTarget->value,
            'locale' => $locale,
            ...($filters ?? new BoliveFilters())->toVariables(),
        ]);

        return Operation::objectAt($data, 'viewer', 'bolive', 'stats');
    }

    /**
     * @return array<mixed>|null the entities in `edges` and the totals per time range in `total.ranges`
     */
    public function ticketsTimeSeries(
        \DateTimeInterface $from,
        \DateTimeInterface $to,
        BoliveStatsType $type = BoliveStatsType::Movie,
        BoliveTimeGranularity $timeGranularity = BoliveTimeGranularity::Days,
        BoliveTicketTarget $ticketTarget = BoliveTicketTarget::Showtime,
        ?BoliveFilters $filters = null,
    ): ?array {
        $data = Operation::run($this->client, 'bolive/TicketsTimeSeries', [
            ...self::cinemaDayRange($from, $to),
            'type' => $type->value,
            'timeGranularity' => $timeGranularity->value,
            'ticketTarget' => $ticketTarget->value,
            ...($filters ?? new BoliveFilters())->toVariables(),
        ]);

        return Operation::objectAt($data, 'viewer', 'bolive', 'stats');
    }

    /**
     * @param string $countryCode ISO 3166-1 alpha-2 for the releases, in any case
     *
     * @return array<mixed>|null the `fullCount` and the movies in `edges`, by ticket count
     */
    public function ongoingMovieList(\DateTimeInterface $from, \DateTimeInterface $to, string $countryCode, ?string $locale = null, int $first = 20, BoliveTicketTarget $ticketTarget = BoliveTicketTarget::Showtime, ?BoliveFilters $filters = null): ?array
    {
        $data = Operation::run($this->client, 'bolive/OngoingMovieList', [
            ...self::cinemaDayRange($from, $to),
            'countryCode' => strtolower($countryCode),
            'locale' => $locale,
            'first' => $first,
            'ticketTarget' => $ticketTarget->value,
            ...($filters ?? new BoliveFilters())->toVariables(),
        ]);

        return Operation::objectAt($data, 'viewer', 'bolive', 'stats');
    }

    /**
     * @return array{start: string, end: string}
     */
    private static function cinemaDayRange(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $dayAfterTo = \DateTimeImmutable::createFromInterface($to)->modify('+1 day');

        return [
            'start' => "{$from->format('Y-m-d')}T03:00:00",
            'end' => "{$dayAfterTo->format('Y-m-d')}T03:00:00",
        ];
    }
}
