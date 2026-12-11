<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverProps;

use Illuminate\Container\Attributes\Singleton;

/**
 * How many times the fixture's resolver was made, so a test can see whether a prop was worked out.
 */
#[Singleton]
final class ResolverCallCounter
{
    public int $count = 0;
}
