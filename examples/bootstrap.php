<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\HttpClient\Psr18Client;
use Xylis\BoxOfficePro\Authenticator;
use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;
use Xylis\BoxOfficePro\Exception\GraphQLException;

require __DIR__.'/../vendor/autoload.php';

/**
 * Logs in with BOXOFFICE_EMAIL and BOXOFFICE_PASSWORD, and keeps the token in var/cache/examples between runs.
 * BOXOFFICE_TOKEN, a token copied from the web app, replaces the login.
 */
function client(): BoxOfficeClient
{
    $email = env('BOXOFFICE_EMAIL') ?? 'token-only@example.invalid';
    $password = env('BOXOFFICE_PASSWORD') ?? '';
    $token = env('BOXOFFICE_TOKEN');

    if (null === $token && '' === $password) {
        fwrite(\STDERR, "Set BOXOFFICE_EMAIL and BOXOFFICE_PASSWORD, or BOXOFFICE_TOKEN.\n");
        exit(2);
    }

    if (null === $token) {
        $tokenCache = new FilesystemAdapter('boxoffice', 0, __DIR__.'/../var/cache/examples');
    } else {
        $tokenCache = new ArrayAdapter();
        $tokenCache->save($tokenCache->getItem(Authenticator::cacheKey(BoxOfficeClient::DEFAULT_API_HOST, $email))->set($token));
    }

    $factory = new Psr17Factory();
    $httpClient = new Psr18Client(null, $factory, $factory);

    return new BoxOfficeClient($email, $password, $httpClient, $httpClient, $httpClient, $tokenCache);
}

/**
 * Runs the command named by the first argument with the next ones, and prints its result as JSON.
 * The usage comes from the parameters of the closures: an optional one shows its default value.
 *
 * @param list<string>                          $argv
 * @param array<string, array{string, Closure}> $commandList description and closure of each command
 */
function run(array $argv, array $commandList): never
{
    $argumentList = array_slice($argv, 2);
    [, $command] = $commandList[$argv[1] ?? ''] ?? [null, null];
    $function = null === $command ? null : new ReflectionFunction($command);

    if (null === $function
        || count($argumentList) < $function->getNumberOfRequiredParameters()
        || count($argumentList) > $function->getNumberOfParameters()) {
        fwrite(\STDERR, usage(basename($argv[0]), $commandList));
        exit(2);
    }

    try {
        echo json($function->invoke(...$argumentList));
    } catch (GraphQLException $exception) {
        fwrite(\STDERR, "{$exception->getMessage()}\n".json($exception->errorList));
        exit(1);
    } catch (BoxOfficeExceptionInterface|ValueError|DateMalformedStringException $exception) {
        fwrite(\STDERR, "{$exception->getMessage()}\n");
        exit(1);
    }

    exit(0);
}

/**
 * @param array<string, array{string, Closure}> $commandList
 */
function usage(string $script, array $commandList): string
{
    $usage = "Usage: php examples/{$script} <command> [argument...]\n\nCommands:\n";

    foreach ($commandList as $name => [$description, $command]) {
        $parameterList = array_map(
            static function (ReflectionParameter $parameter): string {
                if (!$parameter->isOptional()) {
                    return "<{$parameter->getName()}>";
                }

                $default = $parameter->getDefaultValue();

                return is_string($default) && '' !== $default ? "[{$parameter->getName()}={$default}]" : "[{$parameter->getName()}]";
            },
            new ReflectionFunction($command)->getParameters(),
        );

        $usage .= "  {$name} ".implode(' ', $parameterList)."\n      {$description}\n";
    }

    return $usage;
}

function json(mixed $value): string
{
    return json_encode($value, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)."\n";
}

function env(string $name): ?string
{
    $value = getenv($name);

    return is_string($value) && '' !== $value ? $value : null;
}

/**
 * An empty CLI argument means "not given", for the nullable parameters of the helpers.
 */
function nullIfEmpty(string $value): ?string
{
    return '' === $value ? null : $value;
}
