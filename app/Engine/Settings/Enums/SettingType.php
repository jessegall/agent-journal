<?php

declare(strict_types=1);

namespace App\Engine\Settings\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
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
    case List = 'list';
    case Choice = 'choice';

    /**
     * The value as this type holds it, when it was written as text, such as by a tool: a whole number, a switch, or a
     * list of whole numbers from their text with commas between them, each once and from low to high.
     *
     * @param  string|int|bool|list<int>  $value
     * @return string|int|bool|list<int>
     */
    public function valueFrom(string|int|bool|array $value): string|int|bool|array
    {
        if (! is_string($value)) {
            return $value;
        }

        return match ($this) {
            self::Text, self::Choice => $value,
            self::Number => is_numeric($value) ? (int) $value : $value,
            self::Switch => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value,
            self::List => self::numbersFrom($value),
        };
    }

    /**
     * Whether the value is of this type.
     */
    public function accepts(mixed $value): bool
    {
        return match ($this) {
            self::Text, self::Choice => is_string($value),
            self::Number => is_int($value),
            self::Switch => is_bool($value),
            self::List => is_array($value) && array_is_list($value) && array_all($value, self::isWholeNumber(...)),
        };
    }

    /**
     * The whole numbers of the text, each once and from low to high; the text itself when a part is no whole number.
     *
     * @param  string  $text
     * @return string|list<int>
     */
    private static function numbersFrom(string $text): string|array
    {
        $pieces = array_map(trim(...), explode(',', $text));
        $filled = array_values(array_filter($pieces, self::isFilled(...)));

        if (! array_all($filled, self::isDigits(...))) {
            return $text;
        }

        $numbers = array_values(array_unique(array_map(intval(...), $filled)));

        sort($numbers);

        return $numbers;
    }

    /**
     * Whether an item of a list is a whole number.
     */
    private static function isWholeNumber(mixed $item): bool
    {
        return is_int($item);
    }

    /**
     * Whether a part of the text is only digits.
     */
    private static function isDigits(string $piece): bool
    {
        return ctype_digit($piece);
    }

    /**
     * Whether a part of the text holds something.
     */
    private static function isFilled(string $piece): bool
    {
        return Option::fromValue($piece)->isDefined();
    }
}
