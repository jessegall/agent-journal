<?php

declare(strict_types=1);

namespace App\Engine\Utils;

/**
 * A value in the cache as it stood at one moment, with the number of that version.
 */
final readonly class CachedVersion
{
    /**
     * @param  int  $number
     * @param  array<array-key, mixed>  $value
     */
    public function __construct(public int $number, public array $value) {}
}
