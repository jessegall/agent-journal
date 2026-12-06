<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Resolver\Contracts\Resolver;

/**
 * What a #[Resolver] attribute asks of the records an injected resolver's makers pick out, such as reading them locked.
 */
final readonly class ResolverOptions
{
    public function __construct(public bool $isLocked) {}
}
