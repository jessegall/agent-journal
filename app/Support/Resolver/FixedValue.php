<?php

declare(strict_types=1);

namespace App\Support\Resolver;

/**
 * A string a scope takes as it is, given as a named argument of #[Scoped], where a bare string would name a path.
 */
final readonly class FixedValue
{
    public function __construct(public string $value) {}
}
