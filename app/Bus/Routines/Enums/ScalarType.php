<?php

declare(strict_types=1);

namespace App\Bus\Routines\Enums;

enum ScalarType: string
{
    case Boolean = 'bool';
    case Integer = 'int';
    case Text = 'string';
    case Decimal = 'float';
    case Void = 'void';

    public function accepts(mixed $result): bool
    {
        return match ($this) {
            self::Boolean => is_bool($result),
            self::Integer => is_int($result),
            self::Text => is_string($result),
            self::Decimal => is_float($result) && is_finite($result),
            self::Void => $result === null,
        };
    }
}
