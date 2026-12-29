<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\Option;
use Laravel\Mcp\Server\Tool;

/**
 * Finds what a call sends as another type than the tool's schema names, also inside an object or a list. A number or a yes
 * or no may be written as text, and a value with several shapes is left to the tool.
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
        $schema = Option::fromValue($tool->toArray()['inputSchema'] ?? null)->getOrElse([]);

        return self::misfitsIn($schema, $arguments, '');
    }

    /**
     * The misfits in one value, by their paths. What was sent empty counts as left out.
     *
     * @param  array<string, mixed>  $schema
     * @param  mixed  $value
     * @param  string  $path
     * @return array<string, string>
     */
    private static function misfitsIn(array $schema, mixed $value, string $path): array
    {
        $type = $schema['type'] ?? '';

        if (in_array($value, [null, ''], true) || ! is_string($type)) {
            return [];
        }

        if (! self::isOfType($type, $value)) {
            return [$path => $type];
        }

        if (! is_array($value)) {
            return [];
        }

        $properties = (array) ($schema['properties'] ?? []);
        $misfits = [];

        foreach ($value as $name => $part) {
            $partSchema = $schema['items'] ?? $properties[$name] ?? [];
            $partPath = ltrim("{$path}.{$name}", '.');

            $misfits = [...$misfits, ...self::misfitsIn((array) $partSchema, $part, $partPath)];
        }

        return $misfits;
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
