<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Live;

use PHPUnit\Framework\Attributes\DataProvider;
use Xylis\BoxOfficePro\Api\BoxofficeLive;
use Xylis\BoxOfficePro\Exception\GraphQLException;

/**
 * Without the Boxoffice Live product, `viewer.bolive` fails at execution:
 * the test then checks that the server validated the document, since a validation error has no `path`.
 */
final class BoxofficeLiveLiveTest extends LiveTestCase
{
    /**
     * @return iterable<string, array{\Closure(BoxofficeLive): mixed}>
     */
    public static function callProvider(): iterable
    {
        $day = new \DateTimeImmutable('-1 day');

        yield 'liveShowtimeList' => [static fn (BoxofficeLive $live): mixed => $live->liveShowtimeList('VGhlYXRlcjpQNDgzNw==', 'TmV3TW92aWU6Mjc3NDI4', $day, $day)];
        yield 'ranking' => [static fn (BoxofficeLive $live): mixed => $live->ranking($day, $day)];
        yield 'ticketsTimeSeries' => [static fn (BoxofficeLive $live): mixed => $live->ticketsTimeSeries($day, $day)];
        yield 'ongoingMovieList' => [static fn (BoxofficeLive $live): mixed => $live->ongoingMovieList($day, $day, 'FR', 'fr_FR')];
    }

    /**
     * @param \Closure(BoxofficeLive): mixed $call
     */
    #[DataProvider('callProvider')]
    public function testTheDocumentIsValid(\Closure $call): void
    {
        try {
            $call(new BoxofficeLive(self::client()));
        } catch (GraphQLException $exception) {
            foreach ($exception->errorList as $error) {
                self::assertArrayHasKey('path', $error, "Validation error: {$exception->getMessage()}");
            }
        }

        $this->addToAssertionCount(1);
    }
}
