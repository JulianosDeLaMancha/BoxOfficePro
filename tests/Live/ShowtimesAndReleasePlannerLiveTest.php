<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Live;

use Xylis\BoxOfficePro\Api\Movies;
use Xylis\BoxOfficePro\Api\ReleasePlanner;
use Xylis\BoxOfficePro\Api\Showtimes;
use Xylis\BoxOfficePro\Api\Theaters;

final class ShowtimesAndReleasePlannerLiveTest extends LiveTestCase
{
    public function testShowtimesOfARelatedTheater(): void
    {
        $theaterList = new Theaters(self::client())->relatedTheaterList();
        if ([] === $theaterList) {
            self::markTestSkipped('The account manages no theater.');
        }
        self::assertIsString($theaterList[0]['id']);

        $showtimes = new Showtimes(self::client());
        $showtimes->theaterShowtimeList($theaterList[0]['id'], new \DateTimeImmutable(), new \DateTimeImmutable('+6 days'), 'fr_FR');
        $showtimes->topTen(new \DateTimeImmutable('-7 days'), new \DateTimeImmutable('-1 day'), 'FR');

        $this->addToAssertionCount(1);
    }

    public function testReleasePlanner(): void
    {
        $releasePlanner = new ReleasePlanner(self::client());

        $dayList = $releasePlanner->week(new \DateTimeImmutable(), new \DateTimeImmutable('+13 days'), 'FR', 'fr_FR');
        self::assertNotEmpty($dayList);
        self::assertNotEmpty($dayList[0]['releaseList']);

        self::assertNotEmpty($releasePlanner->studioList('FR'));
        self::assertNotEmpty($releasePlanner->weekHistory(50, 2015, 2025, 'FR', 'fr_FR', 2));

        $movieList = new Movies(self::client())->search('Zootopie', 'FR', 'fr_FR', 1);
        self::assertIsString($movieList[0]['id'] ?? null);
        self::assertIsArray($releasePlanner->movieMedia($movieList[0]['id'], 'fr_FR'));
    }
}
