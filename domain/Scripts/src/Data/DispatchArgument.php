<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class DispatchArgument extends Data
{
    /**
     * @param  list<string>  $path
     */
    public function __construct(
        public readonly string $name,
        public readonly array $path,
        public readonly mixed $literal,
    ) {}
}
