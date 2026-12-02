<?php

declare(strict_types=1);

namespace App\Support\Docker\Data;

use Spatie\LaravelData\Dto;

/**
 * A container Docker runs, by the id Docker gave it and the name it runs under.
 */
final class Container extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
    ) {}
}
