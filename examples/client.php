#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

run($argv, [
    'viewer' => [
        'The account: viewer id, and id and name of its company',
        static fn (): array => client()->execute('query { viewer { id company { id name } } }'),
    ],
    'query' => [
        'Any GraphQL document, with its variables as a JSON object',
        static function (string $document, string $variables = '{}'): array {
            $variableObject = json_decode($variables);
            if (!$variableObject instanceof stdClass) {
                throw new ValueError('The variables must be a JSON object.');
            }

            // PHP turns a numeric key into an int, and a GraphQL variable name cannot be numeric
            $variableMap = array_filter(get_object_vars($variableObject), is_string(...), \ARRAY_FILTER_USE_KEY);

            return client()->execute($document, $variableMap);
        },
    ],
]);
