<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

/**
 * The words of JSON Schema a plugin may use for the fields of a tool. Each agent of the project reads them with every
 * request, and one schema its model does not take would stop them all.
 */
final readonly class ToolFieldSchema
{
    private const string OBJECT = 'object';

    private const string LIST = 'array';

    private const array TYPES = [self::OBJECT, self::LIST, 'string', 'number', 'integer', 'boolean'];

    private const string NAME_PATTERN = '/^[A-Za-z_][A-Za-z0-9_-]{0,63}$/D';

    /**
     * Whether the value describes an object, as the input of a tool is; only this one may have no fields.
     */
    public static function isInput(mixed $value): bool
    {
        if (is_array($value) && ($value['properties'] ?? null) === []) {
            unset($value['properties']);
        }

        return self::isSchema($value) && $value['type'] === self::OBJECT;
    }

    /**
     * Whether the value describes one field, with only words that are known here. A list says what it holds.
     */
    private static function isSchema(mixed $value): bool
    {
        return is_array($value)
            && in_array($value['type'] ?? null, self::TYPES, true)
            && ($value['type'] !== self::LIST || array_key_exists('items', $value))
            && array_all($value, self::isWord(?, ?));
    }

    /**
     * Whether the word of a schema may hold the value.
     */
    private static function isWord(mixed $value, int|string $word): bool
    {
        return match ($word) {
            'type' => true,
            'description' => is_string($value),
            'enum' => self::isList($value) && array_all($value, is_scalar(?)),
            'required' => self::isList($value) && array_all($value, is_string(?)),
            'default' => is_scalar($value),
            'items' => self::isSchema($value),
            'properties' => is_array($value) && $value !== [] && array_all($value, self::isField(?, ?)),
            'additionalProperties' => is_bool($value),
            'minimum', 'maximum' => is_int($value) || is_float($value),
            'minLength', 'maxLength', 'minItems', 'maxItems' => is_int($value) && $value >= 0,
            default => false,
        };
    }

    /**
     * Whether the value is a list that holds something.
     */
    private static function isList(mixed $value): bool
    {
        return is_array($value) && $value !== [] && array_is_list($value);
    }

    /**
     * Whether a field has a name a model takes, and a schema.
     */
    private static function isField(mixed $value, int|string $name): bool
    {
        return preg_match(self::NAME_PATTERN, (string) $name) === 1 && self::isSchema($value);
    }
}
