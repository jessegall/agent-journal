<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * A container Docker runs, by the id Docker gave it and the name it runs under.
 */
final readonly class Container
{
    public function __construct(
        public string $id,
        public string $name,
    ) {}
}
