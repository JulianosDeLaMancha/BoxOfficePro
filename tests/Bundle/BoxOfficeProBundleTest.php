<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Bundle;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Xylis\BoxOfficePro\Api\BoxofficeLive;
use Xylis\BoxOfficePro\Api\Movies;
use Xylis\BoxOfficePro\Api\ReleasePlanner;
use Xylis\BoxOfficePro\Api\Showtimes;
use Xylis\BoxOfficePro\Api\Theaters;
use Xylis\BoxOfficePro\BoxOfficeClient;

final class BoxOfficeProBundleTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testTheClientGoesThroughTheConfiguredSymfonyHttpClient(): void
    {
        $client = self::getContainer()->get(BoxOfficeClient::class);
        self::assertInstanceOf(BoxOfficeClient::class, $client);

        self::assertSame(['viewer' => ['id' => 'Vmlld2VyOjE=']], $client->execute('query { viewer { id } }'));
    }

    public function testTheHelpersAreServices(): void
    {
        foreach ([Theaters::class, Movies::class, Showtimes::class, BoxofficeLive::class, ReleasePlanner::class] as $helperClass) {
            self::assertInstanceOf($helperClass, self::getContainer()->get($helperClass));
        }
    }
}
