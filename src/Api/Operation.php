<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;
use Xylis\BoxOfficePro\Exception\UnexpectedResponseException;

/**
 * Runs the documents of resources/graphql/ for the helpers.
 *
 * @internal
 */
final class Operation
{
    private const string GRAPHQL_DIR = __DIR__.'/../../resources/graphql';

    /**
     * Null variables are left out, as the web app does.
     * Connections that only hold `edges` become the list of their nodes.
     *
     * @param array<string, mixed> $variables
     *
     * @return array<mixed>
     *
     * @throws BoxOfficeExceptionInterface
     */
    public static function run(BoxOfficeClient $client, string $name, array $variables = []): array
    {
        $data = $client->execute(
            self::document($name),
            array_filter($variables, static fn (mixed $value): bool => null !== $value),
        );

        return self::flattenConnections($data);
    }

    /**
     * @return array<mixed>|null null when the API returns null along the path
     */
    public static function objectAt(mixed $data, string ...$path): ?array
    {
        foreach ($path as $key) {
            if (null === $data) {
                return null;
            }

            if (!\is_array($data) || !\array_key_exists($key, $data)) {
                $joinedPath = implode('.', $path);

                throw new UnexpectedResponseException("The response has no {$joinedPath}.");
            }

            $data = $data[$key];
        }

        if (null !== $data && !\is_array($data)) {
            $joinedPath = implode('.', $path);

            throw new UnexpectedResponseException("{$joinedPath} is not an object or a list in the response.");
        }

        return $data;
    }

    /**
     * @return list<array<mixed>> an empty list when the API returns null along the path
     */
    public static function listAt(mixed $data, string ...$path): array
    {
        return array_values(array_filter(self::objectAt($data, ...$path) ?? [], \is_array(...)));
    }

    /**
     * @param list<array<mixed>> $objectList
     *
     * @return list<array<mixed>> the `$key` member of each object, when it is an object
     */
    public static function pluck(array $objectList, string $key): array
    {
        return array_values(array_filter(
            array_map(static fn (array $object): mixed => $object[$key] ?? null, $objectList),
            \is_array(...),
        ));
    }

    /**
     * Appends the fragments of resources/graphql/fragments/ that the document spreads, and those they spread.
     */
    private static function document(string $name): string
    {
        $document = self::read($name);
        $includedSet = [];

        do {
            preg_match_all('/\.\.\.\s*(?!on\b)([_A-Za-z]\w*)/', $document, $matchList);
            $missingList = array_diff(array_unique($matchList[1]), array_keys($includedSet));

            foreach ($missingList as $fragment) {
                $includedSet[$fragment] = true;
                $document .= "\n".self::read("fragments/{$fragment}");
            }
        } while ([] !== $missingList);

        return $document;
    }

    private static function read(string $name): string
    {
        $document = @file_get_contents(self::GRAPHQL_DIR."/{$name}.graphql");
        if (false === $document) {
            throw new \LogicException("The GraphQL document {$name} does not exist.");
        }

        return $document;
    }

    /**
     * @param array<mixed> $value
     *
     * @return array<mixed>
     */
    private static function flattenConnections(array $value): array
    {
        $value = array_map(
            static fn (mixed $item): mixed => \is_array($item) ? self::flattenConnections($item) : $item,
            $value,
        );

        if (['edges'] !== array_keys($value) || !\is_array($value['edges'])) {
            return $value;
        }

        return array_map(
            static fn (mixed $edge): mixed => \is_array($edge) ? ($edge['node'] ?? null) : null,
            array_values($value['edges']),
        );
    }
}
