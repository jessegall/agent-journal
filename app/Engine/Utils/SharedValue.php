<?php

declare(strict_types=1);

namespace App\Engine\Utils;

/**
 * A shared value as it stood at one moment, with the name of that version.
 */
final readonly class SharedValue
{
    /**
     * @param  string  $version
     * @param  array<array-key, mixed>  $value
     */
    public function __construct(public string $version, public array $value) {}
}
