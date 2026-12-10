<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Api;

use PHPUnit\Framework\TestCase;
use Xylis\BoxOfficePro\Api\BoliveFilters;
use Xylis\BoxOfficePro\Api\BoliveStatsType;
use Xylis\BoxOfficePro\Api\BoliveTicketTarget;
use Xylis\BoxOfficePro\Api\BoliveTimeGranularity;
use Xylis\BoxOfficePro\Api\BoxofficeLive;
use Xylis\BoxOfficePro\Tests\MockApi;

final class BoxofficeLiveTest extends TestCase
{
    public function testARangeCoversWholeCinemaDays(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['bolive' => ['showtimes' => ['total' => ['value' => 12], 'edges' => []]]]]]);

        $showtimes = new BoxofficeLive(MockApi::client([MockApi::login(), $query]))
            ->liveShowtimeList('VGhlYXRlcjox', 'TmV3TW92aWU6MQ==', new \DateTimeImmutable('2026-12-31 22:00'), new \DateTimeImmutable('2026-12-31'));

        self::assertSame(['total' => ['value' => 12], 'edges' => []], $showtimes);
        self::assertSame(
            ['theaterId' => 'VGhlYXRlcjox', 'movieId' => 'TmV3TW92aWU6MQ==', 'start' => '2026-12-31T03:00:00', 'end' => '2027-01-01T03:00:00'],
            MockApi::requestBody($query)['variables'],
        );
    }

    public function testRankingSendsTheFilters(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['bolive' => ['stats' => ['edges' => [['node' => ['movie' => ['id' => '1']]]]]]]]]);

        $ranking = new BoxofficeLive(MockApi::client([MockApi::login(), $query]))->ranking(
            new \DateTimeImmutable('2026-12-09'),
            new \DateTimeImmutable('2026-12-10'),
            BoliveTicketTarget::Sale,
            new BoliveFilters(countryCodeList: ['FR'], theaterIdList: ['VGhlYXRlcjox'], audioVersion: 'VO'),
            'fr_FR',
        );

        self::assertSame([['movie' => ['id' => '1']]], $ranking);
        self::assertSame([
            'start' => '2026-12-09T03:00:00',
            'end' => '2026-12-11T03:00:00',
            'ticketTarget' => 'SALE',
            'locale' => 'fr_FR',
            'countryCodes' => ['fr'],
            'theaterIds' => ['VGhlYXRlcjox'],
            'audioVersion' => 'VO',
        ], MockApi::requestBody($query)['variables']);
    }

    public function testTicketsTimeSeries(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['bolive' => ['stats' => ['edges' => [], 'total' => ['ranges' => []]]]]]]);

        new BoxofficeLive(MockApi::client([MockApi::login(), $query]))
            ->ticketsTimeSeries(new \DateTimeImmutable('2026-12-09'), new \DateTimeImmutable('2026-12-09'), BoliveStatsType::Theater, BoliveTimeGranularity::Hours);

        self::assertSame(
            ['start' => '2026-12-09T03:00:00', 'end' => '2026-12-10T03:00:00', 'type' => 'THEATER', 'timeGranularity' => 'HOURS', 'ticketTarget' => 'SHOWTIME'],
            MockApi::requestBody($query)['variables'],
        );
    }

    public function testOngoingMovieList(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['bolive' => ['stats' => ['fullCount' => 0, 'edges' => []]]]]]);

        $movieList = new BoxofficeLive(MockApi::client([MockApi::login(), $query]))
            ->ongoingMovieList(new \DateTimeImmutable('2026-12-09'), new \DateTimeImmutable('2026-12-09'), 'FR', first: 5);

        self::assertSame(['fullCount' => 0, 'edges' => []], $movieList);
        self::assertSame(
            ['start' => '2026-12-09T03:00:00', 'end' => '2026-12-10T03:00:00', 'countryCode' => 'fr', 'first' => 5, 'ticketTarget' => 'SHOWTIME'],
            MockApi::requestBody($query)['variables'],
        );
    }
}
