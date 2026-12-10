<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Xylis\BoxOfficePro\Api\BoxofficeLive;
use Xylis\BoxOfficePro\Api\Movies;
use Xylis\BoxOfficePro\Api\ReleasePlanner;
use Xylis\BoxOfficePro\Api\Showtimes;
use Xylis\BoxOfficePro\Api\Theaters;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class BoxOfficeProBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('email')->isRequired()->cannotBeEmpty()->end()
                ->scalarNode('password')->isRequired()->cannotBeEmpty()->end()
                ->scalarNode('api_host')->defaultValue(BoxOfficeClient::DEFAULT_API_HOST)->end()
                ->scalarNode('http_client')
                    ->info('Symfony HttpClient service, used through Psr18Client')
                    ->defaultValue('http_client')
                ->end()
                ->scalarNode('token_cache')
                    ->info('PSR-6 pool that shares the token between processes; null keeps it in the memory of each process')
                    ->defaultValue('cache.app')
                ->end()
            ->end();
    }

    /**
     * @param array{email: string, password: string, api_host: string, http_client: string, token_cache: string|null} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        // without factories, Psr18Client finds the PSR-17 ones of nyholm/psr7 or php-http/discovery
        $services->set('box_office_pro.psr18_client', Psr18Client::class)
            ->args([service($config['http_client'])]);

        $services->set(BoxOfficeClient::class)
            ->args([
                $config['email'],
                $config['password'],
                service('box_office_pro.psr18_client'),
                service('box_office_pro.psr18_client'),
                service('box_office_pro.psr18_client'),
                null === $config['token_cache'] ? null : service($config['token_cache']),
                $config['api_host'],
            ]);

        foreach ([Theaters::class, Movies::class, Showtimes::class, BoxofficeLive::class, ReleasePlanner::class] as $helperClass) {
            $services->set($helperClass)->args([service(BoxOfficeClient::class)]);
        }
    }
}
