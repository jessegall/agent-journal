<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

final readonly class ShelfScope
{
    public function __construct(public string $shelf) {}
}
