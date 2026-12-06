<?php

declare(strict_types=1);

namespace App\Bus\Routines;

enum ScalarType: string
{
    case Boolean = 'bool';
    case Integer = 'int';
    case Text = 'string';
    case Decimal = 'float';
    case Void = 'void';

    public function accepts(mixed $answer): bool
    {
        return match ($this) {
            self::Boolean => is_bool($answer),
            self::Integer => is_int($answer),
            self::Text => is_string($answer),
            self::Decimal => is_float($answer) && is_finite($answer),
            self::Void => $answer === null,
        };
    }
}
