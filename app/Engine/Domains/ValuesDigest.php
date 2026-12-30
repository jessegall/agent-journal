<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * Gives the digest by which one list of values differs from another.
 */
final readonly class ValuesDigest
{
    /**
     * The digest of the values.
     *
     * @param  array<array-key, mixed>  $values
     * @return string
     */
    public static function of(array $values): string
    {
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }
}
