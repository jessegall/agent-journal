<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Append;

use Spatie\LaravelData\Data;

/**
 * A page that declares its title, so nothing is added to it after it is exported.
 */
final class DeclaredTitle extends Data
{
    public function __construct(public readonly string $title) {}
}
