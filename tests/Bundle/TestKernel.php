<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests\Bundle;

use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Kernel;
use Xylis\BoxOfficePro\Api\BoxofficeLive;
use Xylis\BoxOfficePro\Api\Movies;
use Xylis\BoxOfficePro\Api\ReleasePlanner;
use Xylis\BoxOfficePro\Api\Showtimes;
use Xylis\BoxOfficePro\Api\Theaters;
use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\BoxOfficeProBundle;
use Xylis\BoxOfficePro\Tests\MockApi;

final class TestKernel extends Kernel
{
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new BoxOfficeProBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', ['test' => true, 'secret' => 'test', 'http_client' => ['enabled' => true]]);
            $container->loadFromExtension('box_office_pro', [
                'email' => 'jane.doe@example.com',
                'password' => 'secret',
                'http_client' => 'test.mock_http_client',
            ]);
            $container->register('test.mock_http_client', MockHttpClient::class)
                ->setFactory([self::class, 'mockHttpClient']);

            // an app injects them by autowiring; unused, the container would remove them
            foreach ([BoxOfficeClient::class, Theaters::class, Movies::class, Showtimes::class, BoxofficeLive::class, ReleasePlanner::class] as $serviceId) {
                $container->setAlias("test.{$serviceId}", $serviceId)->setPublic(true);
            }
        });
    }

    public static function mockHttpClient(): MockHttpClient
    {
        return new MockHttpClient(static fn (string $method, string $url): MockResponse => str_ends_with($url, '/login')
            ? MockApi::login()
            : MockApi::json(['data' => ['viewer' => ['id' => 'Vmlld2VyOjE=']]]));
    }

    public function getCacheDir(): string
    {
        return "{$this->getProjectDir()}/var/cache/test-kernel/{$this->environment}";
    }

    public function getLogDir(): string
    {
        return "{$this->getProjectDir()}/var/log/test-kernel";
    }
}
