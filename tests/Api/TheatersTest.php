<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Api;

use PHPUnit\Framework\TestCase;
use Xylis\BoxOfficePro\Api\Theaters;
use Xylis\BoxOfficePro\Tests\MockApi;

final class TheatersTest extends TestCase
{
    public function testTheater(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['theater' => ['id' => 'VGhlYXRlcjox', 'name' => 'Le Cinéma']]]]);

        $theater = new Theaters(MockApi::client([MockApi::login(), $query]))->theater('VGhlYXRlcjox');

        self::assertSame(['id' => 'VGhlYXRlcjox', 'name' => 'Le Cinéma'], $theater);
        self::assertSame(['theaterId' => 'VGhlYXRlcjox'], MockApi::requestBody($query)['variables']);
    }

    public function testRelatedTheaterList(): void
    {
        $client = MockApi::client([MockApi::login(), MockApi::json(['data' => ['viewer' => ['relatedTheaters' => [['id' => '1', 'timezone' => 'Europe/Paris']]]]])]);

        self::assertSame([['id' => '1', 'timezone' => 'Europe/Paris']], new Theaters($client)->relatedTheaterList());
    }

    public function testCircuitTheaterList(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['theaters' => ['edges' => [['node' => ['id' => '1']], ['node' => ['id' => '2']]]]]]]);

        $theaterList = new Theaters(MockApi::client([MockApi::login(), $query]))->circuitTheaterList('Q2hhaW46MQ==');

        self::assertSame([['id' => '1'], ['id' => '2']], $theaterList);
        self::assertSame(['circuitId' => 'Q2hhaW46MQ=='], MockApi::requestBody($query)['variables']);
    }

    public function testSearchReturnsTheTheatersOfTheResults(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['search' => ['edges' => [
            ['node' => ['theater' => ['id' => '1']]],
            ['node' => []],
        ]]]]]);

        $theaterList = new Theaters(MockApi::client([MockApi::login(), $query]))->search('Lyon', 5);

        self::assertSame([['id' => '1']], $theaterList);
        self::assertSame(['query' => 'Lyon', 'first' => 5], MockApi::requestBody($query)['variables']);
    }

    public function testCircuitSearchLowercasesTheCountry(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['search' => ['edges' => [['node' => ['chain' => ['id' => '1', 'name' => 'Pathé Cinémas']]]]]]]]);

        $circuitList = new Theaters(MockApi::client([MockApi::login(), $query]))->circuitSearch('Pathe', 'FR');

        self::assertSame([['id' => '1', 'name' => 'Pathé Cinémas']], $circuitList);
        self::assertSame(['query' => 'Pathe', 'countryCode' => 'fr', 'first' => 20], MockApi::requestBody($query)['variables']);
    }

    public function testTheaterGroupList(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['theaterGroups' => ['edges' => [['node' => ['id' => '1', 'state' => 'ACTIVE']]]]]]]);

        $groupList = new Theaters(MockApi::client([MockApi::login(), $query]))->theaterGroupList('Q29tcGFueTox');

        self::assertSame([['id' => '1', 'state' => 'ACTIVE']], $groupList);
        self::assertSame(['companyId' => 'Q29tcGFueTox'], MockApi::requestBody($query)['variables']);
    }
}
