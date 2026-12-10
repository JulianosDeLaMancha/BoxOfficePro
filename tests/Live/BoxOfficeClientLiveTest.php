<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Live;

use Xylis\BoxOfficePro\Exception\GraphQLException;

final class BoxOfficeClientLiveTest extends LiveTestCase
{
    public function testTheViewerIsReadable(): void
    {
        $data = self::client()->execute('query { viewer { id } }');

        self::assertIsArray($data['viewer'] ?? null);
        self::assertIsString($data['viewer']['id'] ?? null);
    }

    public function testAnUnknownFieldThrowsAGraphQLException(): void
    {
        $this->expectException(GraphQLException::class);

        self::client()->execute('query { viewer { fieldThatDoesNotExist } }');
    }
}
