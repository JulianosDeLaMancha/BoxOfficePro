<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Api;

use PHPUnit\Framework\TestCase;
use Xylis\BoxOfficePro\Api\Movies;
use Xylis\BoxOfficePro\Tests\MockApi;

final class MoviesTest extends TestCase
{
    public function testMovie(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['movie' => [
            'id' => 'TmV3TW92aWU6MQ==',
            'actors' => ['edges' => [['node' => ['name' => 'Ginnifer Goodwin']]]],
        ]]]]);

        $movie = new Movies(MockApi::client([MockApi::login(), $query]))->movie('TmV3TW92aWU6MQ==', 'FR', 'fr_FR');

        self::assertSame(['id' => 'TmV3TW92aWU6MQ==', 'actors' => [['name' => 'Ginnifer Goodwin']]], $movie);
        self::assertSame(
            ['movieId' => 'TmV3TW92aWU6MQ==', 'countryCode' => 'fr', 'locale' => 'fr_FR', 'castingCount' => 10],
            MockApi::requestBody($query)['variables'],
        );
    }

    public function testMovieReturnsNullForAnUnknownId(): void
    {
        $client = MockApi::client([MockApi::login(), MockApi::json(['data' => ['viewer' => ['movie' => null]]])]);

        self::assertNull(new Movies($client)->movie('TmV3TW92aWU6MA==', 'fr'));
    }

    public function testSearchReturnsTheMoviesOfTheResults(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['search' => ['edges' => [['node' => ['movie' => ['id' => '1']]]]]]]]);

        $movieList = new Movies(MockApi::client([MockApi::login(), $query]))->search('Zootopie', 'FR', first: 3);

        self::assertSame([['id' => '1']], $movieList);
        self::assertSame(
            ['query' => 'Zootopie', 'countryCode' => 'fr', 'first' => 3, 'castingCount' => 10],
            MockApi::requestBody($query)['variables'],
        );
    }
}
