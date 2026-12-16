<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

/**
 * The SHA-256 of a value written as canonical JSON: object keys sorted at every depth, lists in their order.
 */
final readonly class ToolkitDigest
{
    /**
     * The json flags.
     */
    private const int JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    /**
     * The digest of the value.
     *
     * @param  array<array-key, mixed>  $value
     * @return string
     */
    public static function of(array $value): string
    {
        $json = json_encode(self::canonical($value), self::JSON_FLAGS);

        return hash('sha256', $json);
    }

    /**
     * The value with the keys of every map sorted.
     */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $sorted = array_map(self::canonical(...), $value);

        if (! array_is_list($sorted)) {
            ksort($sorted, SORT_STRING);
        }

        return $sorted;
    }
}
