<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\Option;
use Laravel\Mcp\Server\Tool;

/**
 * Finds what a call leaves out or sends as another type than the tool's schema names, also inside an object or a list.
 * A number or a yes or no may be written as text, and a value with several shapes is left to the tool.
 */
final readonly class MisfitArgumentReader
{
    /**
     * The type each argument has to be, by its path, such as jobs.0.role; none when all of them fit.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $arguments
     * @return array<string, string>
     */
    public function typesFor(Tool $tool, array $arguments): array
    {
        return self::misfitsIn(self::schemaOf($tool), $arguments, []);
    }

    /**
     * The arguments the tool requires that are left out, each by its path, such as access.grants, with the values
     * it may have when they are few.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $arguments
     * @return list<string>
     */
    public function missingFrom(Tool $tool, array $arguments): array
    {
        return self::missingIn(self::schemaOf($tool), $arguments, []);
    }

    /**
     * What the tool takes; nothing named for one without arguments.
     *
     * @param  Tool  $tool
     * @return array<string, mixed>
     */
    private static function schemaOf(Tool $tool): array
    {
        return Option::fromValue($tool->toArray()['inputSchema'] ?? null)->getOrElse([]);
    }

    /**
     * What one value has to hold and does not, by its paths, also inside its fields. An item of a list is left to the
     * tool, which answers each by itself, so one that misses something stops none of the others.
     *
     * @param  array<string, mixed>  $schema
     * @param  mixed  $value
     * @param  list<int|string>  $path
     * @return list<string>
     */
    private static function missingIn(array $schema, mixed $value, array $path): array
    {
        if (! is_array($value) || isset($schema['items'])) {
            return [];
        }

        $missing = [];

        $required = $schema['required'] ?? [];

        foreach (array_diff($required, array_keys($value)) as $name) {
            $enum = self::schemaOfPart($schema, $name)['enum'] ?? [];
            $choices = implode(', ', $enum);
            $place = implode('.', [...$path, $name]);

            $missing[] = $enum === [] ? $place : "{$place} ({$choices})";
        }

        foreach ($value as $name => $part) {
            $missing = [...$missing, ...self::missingIn(self::schemaOfPart($schema, $name), $part, [...$path, $name])];
        }

        return $missing;
    }

    /**
     * What a field or an item of a value has to be; nothing for one the schema does not name.
     *
     * @param  array<string, mixed>  $schema
     * @param  string|int  $name
     * @return array<string, mixed>
     */
    private static function schemaOfPart(array $schema, string|int $name): array
    {
        $properties = (array) ($schema['properties'] ?? []);

        return (array) ($schema['items'] ?? $properties[$name] ?? []);
    }

    /**
     * The misfits in one value, by their paths. What was sent empty counts as left out.
     *
     * @param  array<string, mixed>  $schema
     * @param  mixed  $value
     * @param  list<int|string>  $path
     * @return array<string, string>
     */
    private static function misfitsIn(array $schema, mixed $value, array $path): array
    {
        $choices = self::choicesOf($schema);

        $isLeftOut = $value === null || (is_string($value) && strlen($value) === 0);

        if ($isLeftOut || $choices === []) {
            return [];
        }

        $fitting = array_find($choices, static fn (array $choice): bool => self::isOfType($choice['type'], $value));

        if ($fitting === null) {
            return [implode('.', $path) => implode(' or ', array_column($choices, 'type'))];
        }

        if (! is_array($value)) {
            return [];
        }

        $misfits = [];

        foreach ($value as $name => $part) {
            $misfits = [...$misfits, ...self::misfitsIn(self::schemaOfPart($fitting, $name), $part, [...$path, $name])];
        }

        return $misfits;
    }

    /**
     * What the schema lets a value be, each with one type; nothing when it leaves one of them open.
     *
     * @param  array<string, mixed>  $schema
     * @return list<array<string, mixed>>
     */
    private static function choicesOf(array $schema): array
    {
        $choices = (array) ($schema['anyOf'] ?? [$schema]);
        $isNamed = array_all($choices, static fn (array $choice): bool => is_string($choice['type'] ?? null));

        if ($isNamed) {
            return array_values($choices);
        }

        return [];
    }

    /**
     * Whether the value is of the type, or a text that says such a value; always for a type that is not named here.
     */
    private static function isOfType(string $type, mixed $value): bool
    {
        return match ($type) {
            'string' => is_scalar($value),
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'number' => is_numeric($value),
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== null,
            'array', 'object' => is_array($value),
            default => true,
        };
    }
}
