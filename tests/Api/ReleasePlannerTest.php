<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Api;

use PHPUnit\Framework\TestCase;
use Xylis\BoxOfficePro\Api\ReleasePlanner;
use Xylis\BoxOfficePro\Tests\MockApi;

final class ReleasePlannerTest extends TestCase
{
    public function testWeekReturnsTheMovieReleasesOfEachDay(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['calendar' => ['releaseDays' => [
            ['date' => '2026-12-16', 'releases' => [['movieRelease' => ['id' => '1']], []]],
            ['date' => '2026-12-18', 'releases' => null],
        ]]]]]);

        $dayList = new ReleasePlanner(MockApi::client([MockApi::login(), $query]))
            ->week(new \DateTimeImmutable('2026-12-16'), new \DateTimeImmutable('2026-12-22'), 'FR', 'fr_FR');

        self::assertSame([
            ['date' => '2026-12-16', 'releaseList' => [['id' => '1']]],
            ['date' => '2026-12-18', 'releaseList' => []],
        ], $dayList);
        self::assertSame(
            ['from' => '2026-12-16', 'to' => '2026-12-22', 'countryCode' => 'fr', 'locale' => 'fr_FR'],
            MockApi::requestBody($query)['variables'],
        );
    }

    public function testStudioList(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['calendar' => ['studiosColumns' => [['id' => '1', 'name' => 'Paramount Pictures France']]]]]]);

        $studioList = new ReleasePlanner(MockApi::client([MockApi::login(), $query]))->studioList('FR');

        self::assertSame([['id' => '1', 'name' => 'Paramount Pictures France']], $studioList);
        self::assertSame(['countryCode' => 'fr'], MockApi::requestBody($query)['variables']);
    }

    public function testWeekHistory(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['boxOfficeHistory' => [['year' => 2020, 'sum' => 6330351, 'movies' => []]]]]]);

        $history = new ReleasePlanner(MockApi::client([MockApi::login(), $query]))->weekHistory(50, 2015, 2025, 'FR', 'fr_FR');

        self::assertSame([['year' => 2020, 'sum' => 6330351, 'movies' => []]], $history);
        self::assertSame(
            ['week' => 50, 'startYear' => 2015, 'stopYear' => 2025, 'movieCount' => 10, 'countryCode' => 'fr', 'locale' => 'fr_FR'],
            MockApi::requestBody($query)['variables'],
        );
    }

    public function testMovieMedia(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['movie' => ['id' => '1', 'localizedMovies' => ['edges' => [['node' => ['trailer' => '//video.mp4']]]]]]]]);

        $media = new ReleasePlanner(MockApi::client([MockApi::login(), $query]))->movieMedia('1', 'fr_FR');

        self::assertSame(['id' => '1', 'localizedMovies' => [['trailer' => '//video.mp4']]], $media);
    }
}
