<?php

declare(strict_types=1);

namespace App\Engine\Settings\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The type of value a setting holds.
 */
#[TypeScript]
enum SettingType: string
{
    use ComparesSelf;
    case Text = 'text';
    case Number = 'number';
    case Switch = 'switch';

    /**
     * The value as this type holds it, when it was written as text, such as by a tool: a whole number or a switch.
     */
    public function valueFrom(string|int|bool $value): string|int|bool
    {
        if (! is_string($value)) {
            return $value;
        }

        return match ($this) {
            self::Text => $value,
            self::Number => is_numeric($value) ? (int) $value : $value,
            self::Switch => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value,
        };
    }

    /**
     * Whether the value is of this type.
     */
    public function accepts(mixed $value): bool
    {
        return match ($this) {
            self::Text => is_string($value),
            self::Number => is_int($value),
            self::Switch => is_bool($value),
        };
    }
}
