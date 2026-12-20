<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Options\Option;
use Domain\Integrations\Exceptions\ActionRefused;

/**
 * Checks what an agent gives an action against the schema its owner reviewed: no unknown name, nothing missing, and each
 * value of the type and within the bounds it names. A rule the schema does not name is left to the service.
 */
final readonly class ArgumentValidator
{
    /**
     * The names a schema has for each type of PHP; an array that is no list is an object.
     */
    private const array TYPE_NAMES = [
        'string' => ['string'],
        'int' => ['integer', 'number'],
        'float' => ['number'],
        'bool' => ['boolean'],
        'array' => ['object'],
        'null' => ['null'],
    ];

    /**
     * The types a schema can name.
     */
    private const array TYPES = ['string', 'integer', 'number', 'boolean', 'array', 'object', 'null'];

    /**
     * Refuses a value that does not fit its schema, naming where it stands.
     *
     * @param  mixed  $value
     * @param  array<string, mixed>  $schema
     * @param  list<array-key>  $path  the names that lead to the value
     *
     * @throws ActionRefused
     */
    public static function assertFits(mixed $value, array $schema, array $path = []): void
    {
        $fits = self::hasType($value, $schema)
            && self::isChoice($value, $schema)
            && self::isWithinBounds($value, $schema);

        if (! $fits) {
            throw ActionRefused::argument($path);
        }

        if (is_array($value)) {
            self::assertItemsFit($value, $schema, $path);
        }
    }

    /**
     * Refuses an object with an unknown or missing name, and a list or object with an item that does not fit.
     *
     * @param  array<array-key, mixed>  $value
     * @param  array<string, mixed>  $schema
     * @param  list<array-key>  $path
     *
     * @throws ActionRefused
     */
    private static function assertItemsFit(array $value, array $schema, array $path): void
    {
        foreach (Option::fromArraysValue($schema, 'properties') as $properties) {
            $required = Option::fromArraysValue($schema, 'required')->getOrElse([]);

            self::assertNamesFit($value, $properties, $required, $path);

            foreach ($value as $key => $item) {
                self::assertFits($item, $properties[$key], [...$path, $key]);
            }

            return;
        }

        foreach (Option::fromArraysValue($schema, 'items') as $items) {
            foreach ($value as $key => $item) {
                self::assertFits($item, $items, [...$path, $key]);
            }
        }
    }

    /**
     * Refuses an unknown name and the absence of a required one.
     *
     * @param  array<array-key, mixed>  $value
     * @param  array<array-key, mixed>  $properties
     * @param  list<string>  $required
     * @param  list<array-key>  $path
     *
     * @throws ActionRefused
     */
    private static function assertNamesFit(array $value, array $properties, array $required, array $path): void
    {
        $unknown = array_keys(array_diff_key($value, $properties));
        $missing = array_keys(array_diff_key(array_flip($required), $value));

        foreach ([...$unknown, ...$missing] as $wrong) {
            throw ActionRefused::argument([...$path, $wrong]);
        }
    }

    /**
     * Whether the value is of one of the types the schema names; any value is when it names none, or one that does not exist.
     *
     * @param  mixed  $value
     * @param  array<string, mixed>  $schema
     * @return bool
     */
    private static function hasType(mixed $value, array $schema): bool
    {
        $types = (array) ($schema['type'] ?? self::TYPES);
        $accepted = [...self::typesOf($value), ...array_diff($types, self::TYPES)];

        return array_intersect($types, $accepted) !== [];
    }

    /**
     * The names a schema has for the type of the value.
     *
     * @param  mixed  $value
     * @return list<string>
     */
    private static function typesOf(mixed $value): array
    {
        if ($value === []) {
            return ['array', 'object'];
        }

        if (is_array($value) && array_is_list($value)) {
            return ['array'];
        }

        return self::TYPE_NAMES[get_debug_type($value)];
    }

    /**
     * Whether the value is one of the choices the schema names.
     *
     * @param  mixed  $value
     * @param  array<string, mixed>  $schema
     * @return bool
     */
    private static function isChoice(mixed $value, array $schema): bool
    {
        return ! is_array($schema['enum'] ?? null) || in_array($value, $schema['enum'], true);
    }

    /**
     * Whether a number, the length of a text or the size of a list lies within the bounds the schema names.
     *
     * @param  mixed  $value
     * @param  array<string, mixed>  $schema
     * @return bool
     */
    private static function isWithinBounds(mixed $value, array $schema): bool
    {
        return match (true) {
            is_int($value), is_float($value) => self::isBetween($value, $schema, 'minimum', 'maximum'),
            is_string($value) => self::isBetween(mb_strlen($value), $schema, 'minLength', 'maxLength'),
            is_array($value) => self::isBetween(count($value), $schema, 'minItems', 'maxItems'),
            default => true,
        };
    }

    /**
     * Whether the size is not below the one bound and not above the other.
     *
     * @param  int|float  $size
     * @param  array<string, mixed>  $schema
     * @param  string  $lowest
     * @param  string  $highest
     * @return bool
     */
    private static function isBetween(int|float $size, array $schema, string $lowest, string $highest): bool
    {
        $low = $schema[$lowest] ?? $size;
        $high = $schema[$highest] ?? $size;

        return ! is_numeric($low) || ! is_numeric($high) || ($size >= $low && $size <= $high);
    }
}
