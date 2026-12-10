<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Api;

use PHPUnit\Framework\TestCase;
use Xylis\BoxOfficePro\Api\Showtimes;
use Xylis\BoxOfficePro\Tests\MockApi;

final class ShowtimesTest extends TestCase
{
    public function testTheaterShowtimeList(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['theater' => ['dataapiShowtimes' => ['edges' => [
            ['cursor' => 'Y3Vyc29y', 'node' => ['id' => 'fadc90c0', 'startsAt' => '2026-12-10 17:00:00']],
        ]]]]]]);

        $showtimeList = new Showtimes(MockApi::client([MockApi::login(), $query]))
            ->theaterShowtimeList('VGhlYXRlcjox', new \DateTimeImmutable('2026-12-10 23:30'), new \DateTimeImmutable('2026-12-16'), 'fr_FR');

        self::assertSame([['id' => 'fadc90c0', 'startsAt' => '2026-12-10 17:00:00']], $showtimeList);
        self::assertSame(
            ['theaterId' => 'VGhlYXRlcjox', 'from' => '2026-12-10', 'to' => '2026-12-16', 'locale' => 'fr_FR'],
            MockApi::requestBody($query)['variables'],
        );
    }

    public function testTheaterShowtimeListIsEmptyForAnUnknownTheater(): void
    {
        $client = MockApi::client([MockApi::login(), MockApi::json(['data' => ['viewer' => ['theater' => null]]])]);

        self::assertSame([], new Showtimes($client)->theaterShowtimeList('VGhlYXRlcjow', new \DateTimeImmutable(), new \DateTimeImmutable(), 'fr_FR'));
    }

    public function testTopTen(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['showtimesTopTen' => [['rank' => 1]]]]]);

        $topTen = new Showtimes(MockApi::client([MockApi::login(), $query]))
            ->topTen(new \DateTimeImmutable('2026-12-02'), new \DateTimeImmutable('2026-12-08'), 'FR');

        self::assertSame([['rank' => 1]], $topTen);
        self::assertSame(
            ['startDate' => '2026-12-02', 'endDate' => '2026-12-08', 'countryCode' => 'fr'],
            MockApi::requestBody($query)['variables'],
        );
    }
}
