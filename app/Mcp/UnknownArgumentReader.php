<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\Option;
use Laravel\Mcp\Server\Tool;

/**
 * Finds what a call sends that the tool's schema does not name, also inside an object or a list. An object the schema
 * names no fields of takes any, and so does a value with several shapes.
 */
final readonly class UnknownArgumentReader
{
    /**
     * The arguments the tool does not take, each by its path, such as access.grants.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $arguments
     * @return list<string>
     */
    public function namesIn(Tool $tool, array $arguments): array
    {
        foreach (Option::fromValue($tool->toArray()['inputSchema'] ?? null) as $schema) {
            $paths = self::unknownFieldsIn($schema, $arguments, []);

            return array_map(static fn (array $path): string => implode('.', $path), $paths);
        }

        return [];
    }

    /**
     * The arguments the tool requires that are left out.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $arguments
     * @return list<string>
     */
    public function missingIn(Tool $tool, array $arguments): array
    {
        foreach (Option::fromValue($tool->toArray()['inputSchema']['required'] ?? null) as $required) {
            return array_values(array_diff($required, array_keys($arguments)));
        }

        return [];
    }

    /**
     * The paths inside one value that its schema does not name.
     *
     * @param  array<string, mixed>  $schema
     * @param  mixed  $value
     * @param  list<array-key>  $path
     * @return list<list<array-key>>
     */
    private static function unknownPathsIn(array $schema, mixed $value, array $path): array
    {
        if (! is_array($value)) {
            return [];
        }

        foreach (Option::fromArraysValue($schema, 'items') as $itemSchema) {
            return self::unknownItemPathsIn($itemSchema, $value, $path);
        }

        if (! isset($schema['properties'])) {
            return [];
        }

        return self::unknownFieldsIn($schema, $value, $path);
    }

    /**
     * The paths inside the items of a list that the schema of an item does not name.
     *
     * @param  array<string, mixed>  $schema
     * @param  array<array-key, mixed>  $items
     * @param  list<array-key>  $path
     * @return list<list<array-key>>
     */
    private static function unknownItemPathsIn(array $schema, array $items, array $path): array
    {
        $unknown = [];

        foreach ($items as $index => $item) {
            array_push($unknown, ...self::unknownPathsIn($schema, $item, [...$path, $index]));
        }

        return $unknown;
    }

    /**
     * The paths of the fields the schema of an object does not name, and of those inside the fields it does name.
     *
     * @param  array<string, mixed>  $schema
     * @param  array<array-key, mixed>  $fields
     * @param  list<array-key>  $parents
     * @return list<list<array-key>>
     */
    private static function unknownFieldsIn(array $schema, array $fields, array $parents): array
    {
        $properties = (array) $schema['properties'];
        $unknown = [];

        foreach ($fields as $name => $value) {
            $path = [...$parents, $name];

            if (! isset($properties[$name])) {
                $unknown[] = $path;

                continue;
            }

            array_push($unknown, ...self::unknownPathsIn($properties[$name], $value, $path));
        }

        return $unknown;
    }
}
