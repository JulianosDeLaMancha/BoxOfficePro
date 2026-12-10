<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Live;

use Xylis\BoxOfficePro\Api\Movies;
use Xylis\BoxOfficePro\Api\Theaters;

final class TheatersAndMoviesLiveTest extends LiveTestCase
{
    public function testTheaters(): void
    {
        $theaters = new Theaters(self::client());

        $theaterList = $theaters->search('Lyon', 1);
        self::assertCount(1, $theaterList);
        self::assertIsString($theaterList[0]['id']);

        $theater = $theaters->theater($theaterList[0]['id']);
        self::assertSame($theaterList[0], $theater);

        $circuitList = $theaters->circuitSearch('Pathe', 'FR', 1);
        self::assertCount(1, $circuitList);
        self::assertIsString($circuitList[0]['id']);

        self::assertNotEmpty($theaters->circuitTheaterList($circuitList[0]['id']));

        $company = self::client()->execute('query { viewer { company { id } } }');
        self::assertIsArray($company['viewer']);
        self::assertIsArray($company['viewer']['company']);
        self::assertIsString($company['viewer']['company']['id']);
        $theaters->theaterGroupList($company['viewer']['company']['id']);
    }

    public function testMovies(): void
    {
        $movies = new Movies(self::client());

        $movieList = $movies->search('Zootopie', 'FR', 'fr_FR', 1);
        self::assertCount(1, $movieList);
        self::assertIsArray($movieList[0]['mainRelease']);
        self::assertIsString($movieList[0]['id']);

        $movie = $movies->movie($movieList[0]['id'], 'FR', 'fr_FR');
        self::assertIsArray($movie);
        self::assertSame($movieList[0]['title'], $movie['title']);
    }
}
