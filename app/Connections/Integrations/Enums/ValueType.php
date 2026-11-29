<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * The type of an action's input or output value.
 */
enum ValueType: string
{
    private const string UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    case String = 'string';
    case Uuid = 'uuid';
    case Integer = 'integer';
    case Boolean = 'boolean';

    /**
     * Whether a value given or answered is of this type.
     */
    public function accepts(mixed $value): bool
    {
        return match ($this) {
            self::String => is_string($value),
            self::Uuid => is_string($value) && preg_match(self::UUID, $value) === 1,
            self::Integer => is_int($value),
            self::Boolean => is_bool($value),
        };
    }
}
