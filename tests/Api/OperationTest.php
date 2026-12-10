<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Api;

use PHPUnit\Framework\TestCase;
use Xylis\BoxOfficePro\Api\Operation;
use Xylis\BoxOfficePro\Exception\UnexpectedResponseException;
use Xylis\BoxOfficePro\Tests\MockApi;

final class OperationTest extends TestCase
{
    public function testRunAppendsTheSpreadFragmentsAndLeavesNullVariablesOut(): void
    {
        $query = MockApi::json(['data' => ['viewer' => ['theater' => null]]]);

        Operation::run(MockApi::client([MockApi::login(), $query]), 'theaters/Theater', ['theaterId' => 'VGhlYXRlcjox', 'other' => null]);

        $body = MockApi::requestBody($query);
        self::assertSame(['theaterId' => 'VGhlYXRlcjox'], $body['variables']);
        self::assertIsString($body['query']);
        self::assertStringContainsString('...TheaterFields', $body['query']);
        self::assertSame(1, substr_count($body['query'], 'fragment TheaterFields on Theater'));
    }

    public function testRunTurnsConnectionsIntoNodeLists(): void
    {
        $client = MockApi::client([MockApi::login(), MockApi::json(['data' => ['viewer' => [
            'theaters' => ['edges' => [['node' => ['id' => '1', 'actors' => ['edges' => [['node' => ['name' => 'A']]]]]]]],
            'stats' => ['total' => 3, 'edges' => [['node' => ['id' => '2']]]],
        ]]])]);

        $data = Operation::run($client, 'theaters/Theater');

        self::assertSame([
            'viewer' => [
                'theaters' => [['id' => '1', 'actors' => [['name' => 'A']]]],
                'stats' => ['total' => 3, 'edges' => [['node' => ['id' => '2']]]],
            ],
        ], $data);
    }

    public function testObjectAtReturnsNullWhenTheApiReturnsNullOnThePath(): void
    {
        self::assertNull(Operation::objectAt(['viewer' => null], 'viewer', 'theater'));
        self::assertNull(Operation::objectAt(['viewer' => ['theater' => null]], 'viewer', 'theater'));
        self::assertSame([], Operation::listAt(['viewer' => ['theaters' => null]], 'viewer', 'theaters'));
    }

    public function testObjectAtThrowsWhenThePathIsMissing(): void
    {
        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The response has no viewer.theater.');

        Operation::objectAt(['viewer' => []], 'viewer', 'theater');
    }

    public function testObjectAtThrowsOnAScalar(): void
    {
        $this->expectException(UnexpectedResponseException::class);

        Operation::objectAt(['viewer' => ['theater' => 'oops']], 'viewer', 'theater');
    }

    public function testAnUnknownDocumentIsALogicError(): void
    {
        $this->expectException(\LogicException::class);

        Operation::run(MockApi::client([]), 'theaters/DoesNotExist');
    }
}
