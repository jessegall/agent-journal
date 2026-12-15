<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The config keys whose value differs between two versions of one config file, each written in full with the file's name
 * in front, such as journal.accounts.root; a key added or removed counts as changed.
 */
final readonly class ConfigChange
{
    /**
     * The changed keys of the file.
     *
     * @param  string  $file  the config file's name without .php, such as journal
     * @param  array<mixed>  $before
     * @param  array<mixed>  $after
     * @return list<string>
     */
    public static function keysBetween(string $file, array $before, array $after): array
    {
        $old = self::flattened($file, $before);
        $new = self::flattened($file, $after);
        $keys = array_unique([...array_keys($old), ...array_keys($new)]);

        return array_values(array_filter($keys, fn (string $key): bool => ($old[$key] ?? null) !== ($new[$key] ?? null)));
    }

    /**
     * The values of the array by their full keys; a list counts as one value, as its items have no names.
     *
     * @param  string  $prefix
     * @param  array<mixed>  $values
     * @return array<string, mixed>
     */
    private static function flattened(string $prefix, array $values): array
    {
        $flat = [];

        foreach ($values as $key => $value) {
            $fullKey = "{$prefix}.{$key}";

            if (is_array($value) && $value !== [] && ! array_is_list($value)) {
                $flat = [
                    ...$flat,
                    ...self::flattened($fullKey, $value),
                ];

                continue;
            }

            $flat[$fullKey] = $value;
        }

        return $flat;
    }
}
