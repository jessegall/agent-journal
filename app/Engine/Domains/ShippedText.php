<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * The value of a part of a shipped record as the one text it is compared and shown by.
 */
final readonly class ShippedText
{
    /**
     * A yes or no as 1 or 0, a list or map as JSON over several lines with its keys in order, and a text as it is.
     *
     * @param  array<array-key, mixed>|bool|string  $value
     * @return string
     */
    public static function of(array|bool|string $value): string
    {
        if (is_bool($value)) {
            if ($value) {
                return '1';
            }

            return '0';
        }

        if (is_string($value)) {
            return $value;
        }

        return json_encode(
            self::ordered($value),
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * The digest of the text of a part.
     */
    public static function digestOf(string $text): string
    {
        return hash('sha256', $text);
    }

    /**
     * The same value with the keys of every map in order, as the database gives them back in an order of its own.
     *
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private static function ordered(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::orderedWithin(...), $value);
    }

    /**
     * A value inside a list or map, in order when it is one itself.
     */
    private static function orderedWithin(mixed $value): mixed
    {
        if (is_array($value)) {
            return self::ordered($value);
        }

        return $value;
    }
}
